<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CampaignController extends Controller
{
    private const GAME_TYPES = ['AD&D'];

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
                'game_type' => $campaign->game_type,
                'frame' => $campaign->frame,
                'members_count' => $campaign->members_count,
            ]);

        return Inertia::render('Dashboard', ['campaigns' => $campaigns]);
    }

    public function listing(Request $request): InertiaResponse
    {
        return Inertia::render('Campaigns/Index', [
            'campaigns' => $request->user()->campaigns()
                ->where('campaigns.created_by', $request->user()->getKey())
                ->orderBy('campaigns.name')
                ->get(['campaigns.id', 'campaigns.name', 'campaigns.frame'])
                ->map(fn (Campaign $campaign): array => [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'frame' => $campaign->frame,
                ]),
            'gameTypes' => self::GAME_TYPES,
        ]);
    }

    public function show(Campaign $campaign): InertiaResponse
    {
        Gate::authorize('view', $campaign);

        $campaign->load('members');
        $canEdit = Gate::allows('update', $campaign);
        $canGenerateQuest = Gate::allows('generateQuest', $campaign);
        $quests = $campaign->quests()
            ->whereIn('status', $canGenerateQuest ? ['proposed', 'saved'] : ['saved'])
            ->latest('id')
            ->get(['id', 'title', 'summary', 'status']);
        // Select private text only for a campaign master. Private-only entries
        // are also absent from the participant's response.
        $notes = $campaign->notes()->latest('id');
        if (! $canEdit) {
            $notes->whereNotNull('public_text');
        }

        return Inertia::render('Campaigns/Show', [
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'context' => $campaign->context,
                'game_type' => $campaign->game_type,
                'quests' => $quests->map(function ($quest) use ($campaign, $canGenerateQuest): array {
                    $data = $quest->toArray();
                    if ($canGenerateQuest && $quest->status === 'proposed') {
                        $data['save_url'] = route('campaigns.quests.save', [$campaign, $quest], false);
                    }

                    return $data;
                }),
                'places' => $campaign->places()->orderBy('name')->get(['id', 'name', 'description']),
                'notes' => $notes->get($canEdit ? ['id', 'public_text', 'private_text'] : ['id', 'public_text'])
                    ->map(function ($note) use ($campaign, $canEdit): array {
                        $data = $note->toArray();
                        if ($canEdit) {
                            $data['private_text'] = $note->private_text;
                            $data['update_url'] = route('campaigns.notes.update', [$campaign, $note], false);
                        }

                        return $data;
                    }),
                'members' => $campaign->members->map(fn ($member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'role' => $member->pivot->role,
                ]),
            ],
            'permissions' => [
                'edit' => $canEdit,
                'invite' => Gate::allows('invite', $campaign),
                'remove' => Gate::allows('invite', $campaign),
                'generate_quest' => $canGenerateQuest,
            ],
            'contentActions' => [
                'createPlace' => $canEdit ? route('campaigns.places.store', $campaign, false) : null,
                'createNote' => $canEdit ? route('campaigns.notes.store', $campaign, false) : null,
                'createQuest' => $canGenerateQuest ? route('campaigns.quests.store', $campaign, false) : null,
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
            'game_type' => ['nullable', 'string', Rule::in(self::GAME_TYPES)],
        ]);
        $creator = $request->user();

        $campaign = DB::transaction(function () use ($creator, $validated): Campaign {
            $campaign = Campaign::create([
                ...$validated,
                'created_by' => $creator->getKey(),
                'context' => $validated['context'] ?? '',
                'frame' => Campaign::FRAMES[array_rand(Campaign::FRAMES)],
            ]);

            $campaign->members()->attach($creator, ['role' => CampaignRole::GameMaster->value]);

            return $campaign;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La campagne a bien été créée.',
        ]);

        return to_route('campaigns.show', $campaign);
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
