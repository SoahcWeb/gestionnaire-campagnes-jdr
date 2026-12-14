<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CampaignContentController extends Controller
{
    public function storePlace(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('update', $campaign);

        $campaign->places()->create($request->validateWithBag('place', [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
        ]));

        return back();
    }

    public function storeQuest(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('generateQuest', $campaign);

        $campaign->quests()->create([
            ...$this->validateQuest($request, $campaign, 'quest'),
        ]);

        return back();
    }

    public function saveQuest(Request $request, Campaign $campaign, int $quest): RedirectResponse
    {
        Gate::authorize('generateQuest', $campaign);

        $draft = $campaign->quests()->where('status', 'proposed')->findOrFail($quest);
        $draft->update([
            ...$this->validateQuest($request, $campaign, 'quest-'.$quest, $quest),
        ]);

        return back();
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
