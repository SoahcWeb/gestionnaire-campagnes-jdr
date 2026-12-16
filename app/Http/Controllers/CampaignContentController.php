<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Quest;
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

        $this->persistQuest($request, $campaign);

        return back();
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

    private function persistQuest(Request $request, Campaign $campaign, ?int $quest = null): void
    {
        $bag = $quest === null ? 'quest' : 'quest-'.$quest;
        $data = $this->validateQuest($request, $campaign, $bag, $quest);
        if ($quest === null) {
            $data['image_settings'] ??= ['mode' => 'default'];
        }
        $mode = $data['image_settings']['mode'] ?? null;
        $file = $request->file('image_file');
        $newPath = $mode === 'upload' && $file instanceof UploadedFile
            ? $file->store('quest-images', 'local')
            : null;
        unset($data['image_file']);

        if ($newPath === false) {
            throw ValidationException::withMessages([
                'image_file' => 'L’image de quête n’a pas pu être enregistrée.',
            ])->errorBag($bag);
        }

        try {
            $oldPath = DB::transaction(function () use ($campaign, $quest, $data, $mode, $newPath, $bag): ?string {
                $entry = $quest === null
                    ? $campaign->quests()->make()
                    : $campaign->quests()->where('status', 'proposed')->lockForUpdate()->findOrFail($quest);
                $previousPath = $entry->image_path;

                if ($mode === 'upload' && ! $newPath && ! $previousPath) {
                    throw ValidationException::withMessages([
                        'image_file' => 'Choisissez une image à téléverser.',
                    ])->errorBag($bag);
                }

                if ($mode !== null) {
                    $data['image_path'] = $mode === 'upload' ? ($newPath ?? $previousPath) : null;
                }
                if ($mode === 'default') {
                    $data['image_settings']['default_path'] = $entry->image_settings['default_path']
                        ?? Arr::random(Quest::defaultImagePaths($campaign->gameTheme()));
                }

                $entry->fill($data)->save();

                return $previousPath !== $entry->image_path ? $previousPath : null;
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
    }

    public function storeNote(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('update', $campaign);

        $campaign->notes()->create($this->validateNote($request, 'note'));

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
    private function validateQuest(Request $request, Campaign $campaign, string $bag, ?int $quest = null): array
    {
        $textFields = [
            'description', 'objective', 'secondary_objectives', 'duration',
            'difficulty', 'mood', 'rewards', 'consequences', 'private_notes',
        ];
        $keys = [...$textFields, 'type', 'start_place_id', 'place_ids', 'character_ids', 'quest_ids'];
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::in(['proposed', 'saved'])],
            'image_settings' => ['sometimes', 'array:mode,description,style', 'min:1'],
            'image_settings.mode' => ['required_with:image_settings', Rule::in(['default', 'upload', 'generate'])],
            'image_settings.description' => ['exclude_unless:image_settings.mode,generate', 'required', 'string', 'max:5000'],
            'image_settings.style' => ['exclude_unless:image_settings.mode,generate', 'nullable', 'string', 'max:255'],
            'image_file' => ['exclude_unless:image_settings.mode,upload', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'details' => ['sometimes', 'array:'.implode(',', $keys)],
            'details.type' => ['nullable', Rule::in(['investigation', 'exploration', 'social', 'combat', 'infiltration', 'survival', 'other'])],
            'details.start_place_id' => ['nullable', 'integer', Rule::exists('campaign_places', 'id')->where('campaign_id', $campaign->id)],
        ];

        foreach ($textFields as $field) {
            $rules['details.'.$field] = ['nullable', 'string', 'max:10000'];
        }

        foreach (['place_ids' => 'campaign_places', 'character_ids' => 'characters', 'quest_ids' => 'quests'] as $field => $table) {
            $rules['details.'.$field] = ['sometimes', 'array', 'max:100'];
            $rules['details.'.$field.'.*'] = ['integer', 'distinct', Rule::exists($table, 'id')->where('campaign_id', $campaign->id)];
        }

        if ($quest !== null) {
            $rules['details.quest_ids.*'][] = Rule::notIn([$quest]);
        }

        $data = $request->validateWithBag($bag, $rules);
        $data['status'] ??= $quest === null ? 'proposed' : 'saved';

        return $data;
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
