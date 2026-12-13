<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Exceptions\QuestGenerationException;
use App\Models\Campaign;
use App\Models\Quest;
use App\Services\QuestDraftGenerator;
use Illuminate\Http\JsonResponse;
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
                'game_type' => $campaign->game_type,
                'status' => $campaign->status,
                'role' => $campaign->pivot->role,
                'members_count' => $campaign->members_count,
            ]);

        return Inertia::render('Dashboard', [
            'campaigns' => $campaigns,
            'createdCampaignId' => $request->session()->get('createdCampaignId'),
        ]);
    }

    public function show(Request $request, Campaign $campaign): InertiaResponse
    {
        Gate::authorize('view', $campaign);

        $campaign->load('members');
        $canGenerateQuest = Gate::allows('generateQuest', $campaign);
        $questAiFake = (bool) config('services.quest_ai.fake');
        $questGenerationFake = $questAiFake && app()->environment('local', 'testing');
        $questGenerationEnabled = $questAiFake
            ? $questGenerationFake
            : (bool) config('services.quest_ai.enabled')
                && filled(config('ai.providers.openrouter.key'));
        $quests = $campaign->quests()
            ->latest('id')
            ->get(['id', 'campaign_id', 'title', 'summary', 'status'])
            ->filter(fn (Quest $quest): bool => Gate::allows('viewQuest', [$campaign, $quest]))
            ->values();

        return Inertia::render('Campaigns/Show', [
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'context' => $campaign->context,
                'game_type' => $campaign->game_type,
                'status' => $campaign->status,
                'quests' => $quests,
                'questDraft' => $canGenerateQuest
                    ? $request->session()->get('questDraft')
                    : null,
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
                'quest_generation_enabled' => $canGenerateQuest && $questGenerationEnabled,
                'quest_generation_fake' => $canGenerateQuest && $questGenerationFake,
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
            'game_type' => ['nullable', 'string', 'max:80'],
            'status' => ['sometimes', 'required', 'string', 'in:active,archived'],
        ]);
        $creator = $request->user();

        $campaign = DB::transaction(function () use ($creator, $validated): Campaign {
            $campaign = Campaign::create([
                ...$validated,
                'created_by' => $creator->getKey(),
                'context' => $validated['context'] ?? '',
                'game_type' => $validated['game_type'] ?? null,
                'status' => $validated['status'] ?? 'active',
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
            'game_type' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'string', 'in:active,archived'],
        ]);
        $validated['context'] ??= '';

        $campaign->update($validated);

        return back();
    }

    public function generateQuest(
        Request $request,
        Campaign $campaign,
        QuestDraftGenerator $generator,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('generateQuest', $campaign);

        $validated = $request->validate([
            'objective' => ['required', 'string', 'max:1000'],
            'context' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $draft = $generator->generate(
                $validated['objective'],
                $validated['context'] ?? null,
            );
        } catch (QuestGenerationException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], $exception->statusCode);
            }

            return back()->withErrors(['generation' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['draft' => $draft]);
        }

        return back()->with('questDraft', $draft);
    }

    public function storeQuest(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('saveQuest', $campaign);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:10000'],
        ]);

        $campaign->quests()->create([
            ...$validated,
            'status' => 'saved',
        ]);

        return back();
    }

    public function updateQuest(Request $request, Campaign $campaign, Quest $quest): RedirectResponse
    {
        Gate::authorize('updateQuest', [$campaign, $quest]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:10000'],
        ]);

        $quest->update($validated);

        return back();
    }

    public function showQuest(Campaign $campaign, Quest $quest): JsonResponse
    {
        Gate::authorize('viewQuest', [$campaign, $quest]);

        return response()->json([
            'id' => $quest->id,
            'campaign_id' => $quest->campaign_id,
            'title' => $quest->title,
            'summary' => $quest->summary,
            'status' => $quest->status,
        ]);
    }
}
