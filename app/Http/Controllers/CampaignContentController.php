<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
            ...$this->validateQuest($request, 'quest'),
            'status' => 'saved',
        ]);

        return back();
    }

    public function saveQuest(Request $request, Campaign $campaign, int $quest): RedirectResponse
    {
        Gate::authorize('generateQuest', $campaign);

        $draft = $campaign->quests()->where('status', 'proposed')->findOrFail($quest);
        $draft->update([
            ...$this->validateQuest($request, 'quest-'.$quest),
            'status' => 'saved',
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
    private function validateQuest(Request $request, string $bag): array
    {
        return $request->validateWithBag($bag, [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:10000'],
        ]);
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
