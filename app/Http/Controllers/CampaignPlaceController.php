<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignPlace;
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
        $this->persist($request, $campaign);

        return back();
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

    private function persist(Request $request, Campaign $campaign, ?int $place = null): void
    {
        $bag = $place === null ? 'place' : 'place-'.$place;
        $data = $this->validatePlace($request, $campaign, $bag, $place);
        $file = $data['image_file'] ?? null;
        $remove = $request->boolean('remove_image');
        unset($data['image_file'], $data['remove_image']);

        $newPath = $file instanceof UploadedFile ? $file->store('place-images', 'local') : null;
        if ($newPath === false) {
            throw ValidationException::withMessages([
                'image_file' => 'Impossible d’enregistrer l’image du lieu.',
            ])->errorBag($bag);
        }

        try {
            $oldPath = DB::transaction(function () use ($campaign, $place, $data, $newPath, $remove): ?string {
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

    /** @return array<string, mixed> */
    private function validatePlace(Request $request, Campaign $campaign, string $bag, ?int $place): array
    {
        $rules = [
            'name' => [$place === null ? 'required' : 'required_without:image_file', 'string', 'max:120'],
            'type' => ['sometimes', 'required', Rule::in(CampaignPlace::TYPES)],
            'status' => ['sometimes', 'required', Rule::in(CampaignPlace::STATUSES)],
            'summary' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'details' => ['sometimes', 'array:region,access,ambience,sensory_details,interactions,public_clues,examinable,consequences,points_of_interest,character_ids,quest_ids,neighbor_ids,note_ids'],
            'details.region' => ['nullable', 'string', 'max:255'],
            'details.access' => ['nullable', 'string', 'max:5000'],
            'details.ambience' => ['nullable', 'string', 'max:5000'],
            'details.sensory_details' => ['nullable', 'string', 'max:5000'],
            'details.interactions' => ['nullable', 'string', 'max:5000'],
            'details.public_clues' => ['nullable', 'string', 'max:5000'],
            'details.examinable' => ['nullable', 'string', 'max:5000'],
            'details.consequences' => ['nullable', 'string', 'max:5000'],
            'details.points_of_interest' => ['sometimes', 'array', 'max:30'],
            'details.points_of_interest.*' => ['array:name,description'],
            'details.points_of_interest.*.name' => ['required', 'string', 'max:120'],
            'details.points_of_interest.*.description' => ['nullable', 'string', 'max:5000'],
            'private_details' => ['sometimes', 'array:clues,dangers,notes,secrets,moment,event'],
            'image_file' => ['nullable', 'prohibited_if:remove_image,1', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_image' => ['sometimes', 'boolean'],
        ];

        foreach (['clues', 'dangers', 'notes', 'secrets', 'moment', 'event'] as $field) {
            $rules['private_details.'.$field] = ['nullable', 'string', 'max:10000'];
        }

        foreach (['character_ids' => 'characters', 'quest_ids' => 'quests', 'neighbor_ids' => 'campaign_places', 'note_ids' => 'campaign_notes'] as $field => $table) {
            $rules['details.'.$field] = ['sometimes', 'array', 'max:100'];
            $rules['details.'.$field.'.*'] = ['integer', 'distinct', Rule::exists($table, 'id')->where('campaign_id', $campaign->id)];
        }

        if ($place !== null) {
            $rules['details.neighbor_ids.*'][] = Rule::notIn([$place]);
        }

        return $request->validateWithBag($bag, $rules);
    }
}
