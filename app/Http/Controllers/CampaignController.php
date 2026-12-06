<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CampaignController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $campaigns = $request->user()
            ->campaigns()
            ->withCount('members')
            ->orderBy('campaigns.name')
            ->get()
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'role' => $campaign->pivot->role,
                'members_count' => $campaign->members_count,
            ]);

        return Inertia::render('Dashboard', [
            'campaigns' => $campaigns,
            'createdCampaignId' => $request->session()->get('createdCampaignId'),
        ]);
    }

    public function show(Campaign $campaign): InertiaResponse
    {
        Gate::authorize('view', $campaign);

        $campaign->load('members');
        $canGenerateQuest = Gate::allows('generateQuest', $campaign);
        $quests = $campaign->quests()
            ->whereIn('status', $canGenerateQuest ? ['proposed', 'saved'] : ['saved'])
            ->latest('id')
            ->get(['id', 'title', 'summary', 'status']);

        return Inertia::render('Campaigns/Show', [
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'context' => $campaign->context,
                'quests' => $quests,
                'members' => $campaign->members->map(fn ($member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'role' => $member->pivot->role,
                ]),
            ],
            'permissions' => [
                'edit' => Gate::allows('update', $campaign),
                'invite' => Gate::allows('invite', $campaign),
                'remove' => Gate::allows('invite', $campaign),
                'generate_quest' => $canGenerateQuest,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Campaign::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'context' => ['nullable', 'string', 'max:10000'],
        ]);
        $creator = $request->user();

        $campaign = DB::transaction(function () use ($creator, $validated): Campaign {
            $campaign = Campaign::create([
                ...$validated,
                'created_by' => $creator->getKey(),
                'context' => $validated['context'] ?? '',
            ]);

            $campaign->members()->attach($creator, ['role' => CampaignRole::GameMaster->value]);

            return $campaign;
        });

        return to_route('dashboard')->with('createdCampaignId', $campaign->id);
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('update', $campaign);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'context' => ['nullable', 'string', 'max:10000'],
        ]);
        $validated['context'] ??= '';

        $campaign->update($validated);

        return back();
    }

    public function generateQuest(Campaign $campaign): never
    {
        Gate::authorize('generateQuest', $campaign);

        abort(501, 'La génération de quête n’est pas encore disponible.');
    }
}
