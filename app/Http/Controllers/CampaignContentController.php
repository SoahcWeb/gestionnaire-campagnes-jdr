<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Quest;
use App\Rules\CampaignContentRules;
use App\Services\AiProvenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CampaignContentController extends Controller
{
    public function storeQuest(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('generateQuest', $campaign);

        $entry = $this->persistQuest($request, $campaign);

        return to_route('campaigns.quests.show', [$campaign, $entry]);
    }

    public function saveQuest(Request $request, Campaign $campaign, int $quest): RedirectResponse
    {
        Gate::authorize('generateQuest', $campaign);

        abort_unless($campaign->quests()->whereKey($quest)->where('status', 'proposed')->exists(), 404);
        $this->persistQuest($request, $campaign, $quest);

        return back();
    }

    public function questImage(Campaign $campaign, int $quest): StreamedResponse
    {
        Gate::authorize('view', $campaign);
        $entry = $campaign->quests()->findOrFail($quest);
        if ($entry->status !== 'saved') {
            Gate::authorize('generateQuest', $campaign);
        }

        $disk = Storage::disk('local');
        abort_unless($entry->image_path && $disk->exists($entry->image_path), 404);

        return $disk->response($entry->image_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateQuestImage(Request $request, Campaign $campaign, int $quest): RedirectResponse
    {
        Gate::authorize('generateQuest', $campaign);
        $campaign->quests()->findOrFail($quest);
        $this->persistQuest($request, $campaign, $quest, imageOnly: true);

        return back();
    }

    private function persistQuest(Request $request, Campaign $campaign, ?int $quest = null, bool $imageOnly = false): Quest
    {
        $bag = $quest === null ? 'quest' : 'quest-'.$quest;
        $rules = CampaignContentRules::quest($campaign, $quest);
        if ($imageOnly) {
            $rules = Arr::where($rules, fn (array $rules, string $key): bool => str_starts_with($key, 'image_'));
            $rules['image_settings.mode'] = ['required', 'in:upload'];
            $rules['image_file'][] = 'required';
        }
        $data = $request->validateWithBag($bag, $rules);
        if (! $imageOnly) {
            $data['status'] ??= $quest === null ? 'proposed' : 'saved';
        }
        if ($quest === null) {
            $data['image_settings'] ??= ['mode' => 'default'];
        }
        $mode = $data['image_settings']['mode'] ?? null;
        $file = $request->file('image_file');
        $newPath = $mode === 'upload' && $file instanceof UploadedFile
            ? $file->store('quest-images', 'local')
            : null;
        unset($data['image_file']);
        if (! $imageOnly && AiProvenance::verifies($request, "quest:$campaign->id")) {
            $data['ai_generated'] = true;
        }
        if ($newPath || ($mode !== null && $mode !== 'upload')) {
            $data['ai_image_generated'] = $newPath && AiProvenance::isGeneratedImage($request, "quest:$campaign->id", $file);
        }

        if ($newPath === false) {
            throw ValidationException::withMessages([
                'image_file' => 'L’image de quête n’a pas pu être enregistrée.',
            ])->errorBag($bag);
        }

        try {
            [$entry, $oldPath] = DB::transaction(function () use ($campaign, $quest, $data, $mode, $newPath, $bag, $imageOnly): array {
                $entry = $quest === null
                    ? $campaign->quests()->make()
                    : $campaign->quests()->when(! $imageOnly, fn ($query) => $query->where('status', 'proposed'))->lockForUpdate()->findOrFail($quest);
                $previousPath = $entry->image_path;

                if ($mode === 'upload' && ! $newPath && ! $previousPath) {
                    throw ValidationException::withMessages([
                        'image_file' => 'Choisissez une image à téléverser.',
                    ])->errorBag($bag);
                }

                if ($mode !== null) {
                    $data['image_path'] = $mode === 'upload' ? ($newPath ?? $previousPath) : null;
                }
                $entry->fill($data)->save();

                return [$entry, $previousPath !== $entry->image_path ? $previousPath : null];
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            throw $exception;
        }

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $entry;
    }

    public function storeNote(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('update', $campaign);

        $sessionId = $request->integer('game_session_id');
        $bag = $sessionId > 0 ? 'note-session-'.$sessionId : 'note';
        $session = $request->validateWithBag($bag, [
            'game_session_id' => ['nullable', 'integer', Rule::exists('game_sessions', 'id')->where('campaign_id', $campaign->id)],
        ]);
        $campaign->notes()->create([...$this->validateNote($request, $bag), ...$session]);

        return back();
    }

    public function updateNote(Request $request, Campaign $campaign, int $note): RedirectResponse
    {
        Gate::authorize('update', $campaign);

        $entry = $campaign->notes()->findOrFail($note);
        $entry->update($this->validateNote($request, 'note-'.$note));

        return back();
    }

    /** @return array<string, mixed> */
    private function validateNote(Request $request, string $bag): array
    {
        $validated = $request->validateWithBag($bag, [
            'public_text' => ['required_without:private_text', 'nullable', 'string', 'max:10000'],
            'private_text' => ['required_without:public_text', 'nullable', 'string', 'max:10000'],
        ]);

        return [
            'public_text' => $validated['public_text'] ?? null,
            'private_text' => $validated['private_text'] ?? null,
        ];
    }
}
