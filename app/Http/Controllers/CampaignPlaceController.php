<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignPlace;
use App\Rules\CampaignContentRules;
use App\Services\AiProvenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CampaignPlaceController extends Controller
{
    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('update', $campaign);
        $entry = $this->persist($request, $campaign);

        return to_route('campaigns.places.show', [$campaign, $entry]);
    }

    public function update(Request $request, Campaign $campaign, int $place): RedirectResponse
    {
        Gate::authorize('update', $campaign);
        $campaign->places()->findOrFail($place, ['id']);
        $this->persist($request, $campaign, $place);

        return back();
    }

    public function image(Campaign $campaign, int $place): StreamedResponse
    {
        Gate::authorize('view', $campaign);
        $entry = $campaign->places()->findOrFail($place, ['id', 'image_path']);
        $disk = Storage::disk('local');
        abort_unless($entry->image_path && $disk->exists($entry->image_path), 404);

        return $disk->response($entry->image_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function activity(Request $request, Campaign $campaign, int $place): RedirectResponse
    {
        Gate::authorize('update', $campaign);
        $campaign->places()->findOrFail($place, ['id']);
        $data = $request->validateWithBag('place-activity', [
            'action' => ['required', Rule::in(['visit', 'note'])],
            'note' => ['required_if:action,note', 'nullable', 'string', 'max:2000'],
            'visibility' => ['nullable', Rule::in(['public', 'private'])],
            'visit_date' => ['nullable', 'date_format:Y-m-d'],
            'group' => ['nullable', 'string', 'max:120'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'session_id' => ['nullable', 'integer', Rule::exists('game_sessions', 'id')->where('campaign_id', $campaign->id)],
        ]);

        DB::transaction(function () use ($campaign, $place, $data): void {
            $entry = $campaign->places()->lockForUpdate()->findOrFail($place);
            $date = now()->toIso8601String();

            if ($data['action'] === 'visit') {
                $details = $entry->details ?? [];
                $details['visits'][] = [
                    'date' => $data['visit_date'] ?? $date,
                    'group' => $data['group'] ?? null,
                    'session_id' => $data['session_id'] ?? null,
                    'comment' => $data['comment'] ?? null,
                ];
                $entry->fill(['status' => 'visited', 'details' => $details])->save();

                return;
            }

            $public = ($data['visibility'] ?? 'private') === 'public';
            $campaign->notes()->create([
                'campaign_place_id' => $entry->getKey(),
                'game_session_id' => $data['session_id'] ?? null,
                'public_text' => $public ? $data['note'] : null,
                'private_text' => $public ? null : $data['note'],
            ]);
        });

        return back();
    }

    private function persist(Request $request, Campaign $campaign, ?int $place = null): CampaignPlace
    {
        $bag = $place === null ? 'place' : 'place-'.$place;
        $data = $request->validateWithBag($bag, CampaignContentRules::place($campaign, $place));
        $file = $data['image_file'] ?? null;
        $remove = $request->boolean('remove_image');
        unset($data['image_file'], $data['remove_image']);
        if (AiProvenance::verifies($request, "place:$campaign->id")) {
            $data['ai_generated'] = true;
        }
        if ($file !== null || $remove) {
            $data['ai_image_generated'] = AiProvenance::isGeneratedImage($request, "place:$campaign->id", $file);
        }

        $newPath = $file instanceof UploadedFile ? $file->store('place-images', 'local') : null;
        if ($newPath === false) {
            throw ValidationException::withMessages([
                'image_file' => 'Impossible d’enregistrer l’image du lieu.',
            ])->errorBag($bag);
        }

        try {
            [$entry, $oldPath] = DB::transaction(function () use ($campaign, $place, $data, $newPath, $remove): array {
                $entry = $place === null
                    ? $campaign->places()->make(['status' => 'undiscovered'])
                    : $campaign->places()->lockForUpdate()->findOrFail($place);
                $previousPath = $entry->image_path;

                if (isset($data['details']) || ($data['status'] ?? null) === 'visited') {
                    $details = $data['details'] ?? $entry->details ?? [];
                    $visits = $entry->details['visits'] ?? [];
                    if (($data['status'] ?? null) === 'visited' && $entry->status !== 'visited') {
                        $visits[] = now()->toIso8601String();
                    }
                    if ($visits !== []) {
                        $details['visits'] = $visits;
                    }
                    $data['details'] = $details;
                }
                if (isset($data['private_details'], $entry->private_details['quick_notes'])) {
                    $data['private_details']['quick_notes'] = $entry->private_details['quick_notes'];
                }

                if ($newPath || $remove) {
                    $data['image_path'] = $newPath;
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
}
