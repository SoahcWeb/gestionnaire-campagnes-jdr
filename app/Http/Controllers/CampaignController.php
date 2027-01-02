<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Http\Requests\CampaignSettingsRequest;
use App\Models\Campaign;
use App\Models\CampaignMembership;
use App\Models\CampaignPlace;
use App\Models\Character;
use App\Models\Quest;
use App\Models\User;
use App\Services\AiProvenance;
use App\Services\NpcGameSheet;
use App\Services\PlaceGenerationPricing;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CampaignController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $campaigns = $request->user()
            ->campaigns()
            ->withCount([
                'members',
                'quests as active_quests_count' => fn ($query) => $query->where('status', 'saved'),
            ])
            ->withMin([
                'gameSessions as next_session_at' => fn ($query) => $query->upcoming(),
            ], 'played_at')
            ->withCasts(['next_session_at' => 'datetime'])
            ->orderBy('campaigns.name')
            ->get();

        $nextCampaign = $campaigns->whereNotNull('next_session_at')->sortBy('next_session_at')->first();
        $names = $campaigns->pluck('name', 'id');
        $activity = collect();

        if ($campaigns->isNotEmpty()) {
            $quests = Quest::query()->whereIn('campaign_id', $campaigns->modelKeys())
                ->where('status', 'saved')->whereNotNull('updated_at')->latest('updated_at')->latest('id')->limit(5)
                ->get(['id', 'campaign_id', 'title', 'created_at', 'updated_at']);
            foreach ($quests as $quest) {
                $activity->push([
                    'id' => 'quest-'.$quest->id,
                    'kind' => 'quest',
                    'label' => $quest->created_at?->equalTo($quest->updated_at) ? 'Quête créée' : 'Quête mise à jour',
                    'campaign' => $names[$quest->campaign_id],
                    'summary' => $quest->title,
                    'at' => $quest->updated_at->toISOString(),
                ]);
            }

            $places = CampaignPlace::query()->whereIn('campaign_id', $campaigns->modelKeys())
                ->whereNotNull('created_at')->latest('created_at')->latest('id')->limit(5)
                ->get(['id', 'campaign_id', 'name', 'created_at']);
            foreach ($places as $place) {
                $activity->push([
                    'id' => 'place-'.$place->id,
                    'kind' => 'place',
                    'label' => 'Lieu ajouté',
                    'campaign' => $names[$place->campaign_id],
                    'summary' => $place->name,
                    'at' => $place->created_at->toISOString(),
                ]);
            }
        }

        return Inertia::render('Dashboard', [
            'campaigns' => $campaigns->map(fn (Campaign $campaign): array => [
                ...$this->campaignCard($campaign),
                'description' => $campaign->description,
                'next_session_at' => $campaign->next_session_at?->toISOString(),
            ]),
            'activeQuestCount' => $campaigns->sum('active_quests_count'),
            'nextSession' => $nextCampaign === null ? null : [
                'at' => $nextCampaign->next_session_at?->toISOString(),
                'campaign' => $nextCampaign->name,
            ],
            'activity' => $activity->sortByDesc('at')->take(5)->values(),
        ]);
    }

    public function myGames(Request $request): InertiaResponse
    {
        $user = $request->user();
        $card = fn (Campaign $campaign, bool $isMember): array => [
            ...$this->campaignArtwork($campaign, $isMember),
            'players_count' => (int) $campaign->players_count,
            'game_master' => $campaign->gameMasters->first()?->name,
            'next_session_at' => $campaign->next_session_at?->toISOString(),
        ];

        return Inertia::render('MyGames', [
            'invitations' => $this->campaignCardQuery($user->invitedCampaigns()->wherePivot('role', CampaignRole::Player->value))
                ->withMin(['gameSessions as next_session_at' => fn ($query) => $query->upcoming()], 'played_at')
                ->withCasts(['next_session_at' => 'datetime'])
                ->get()->map(fn (Campaign $campaign): array => [
                    ...$card($campaign, false),
                    'accept_url' => route('my-games.invitations.accept', $campaign, false),
                    'decline_url' => route('my-games.invitations.decline', $campaign, false),
                ]),
            'playerCampaigns' => $this->campaignCardQuery($user->campaigns()->wherePivot('role', CampaignRole::Player->value))->get()->map(fn (Campaign $campaign): array => $card($campaign, true)),
            'gameMasterCampaigns' => $this->campaignCardQuery($user->campaigns()->wherePivot('role', CampaignRole::GameMaster->value))->get()->map(fn (Campaign $campaign): array => $card($campaign, true)),
        ]);
    }

    /**
     * @param  BelongsToMany<Campaign, User, CampaignMembership>  $campaigns
     * @return BelongsToMany<Campaign, User, CampaignMembership>
     */
    private function campaignCardQuery(BelongsToMany $campaigns): BelongsToMany
    {
        $campaigns->select(['campaigns.id', 'campaigns.name', 'campaigns.frame', 'campaigns.game_type', 'campaigns.map_path'])
            ->with('gameMasters:id,name')
            ->withCount(['members as players_count' => fn ($query) => $query->where('campaign_user.role', CampaignRole::Player->value)])
            ->orderBy('campaigns.name')->orderBy('campaigns.id');

        return $campaigns;
    }

    public function listing(Request $request): InertiaResponse
    {
        return Inertia::render('Campaigns/Index', [
            'campaigns' => $request->user()->campaigns()
                ->select(['campaigns.id', 'campaigns.name', 'campaigns.frame', 'campaigns.game_type', 'campaigns.map_path'])
                ->withCount([
                    'members',
                    'members as players_count' => fn ($query) => $query->where('campaign_user.role', CampaignRole::Player->value),
                ])
                ->withMin(['gameSessions as next_session_at' => fn ($query) => $query->upcoming(false)], 'played_at')
                ->withCasts(['next_session_at' => 'datetime'])
                ->where('campaigns.created_by', $request->user()->getKey())
                ->orderBy('campaigns.name')
                ->get()
                ->map(fn (Campaign $campaign): array => [
                    ...$this->campaignCard($campaign),
                    'players_count' => (int) $campaign->players_count,
                    'next_session_at' => $campaign->next_session_at?->toISOString(),
                ]),
            'gameTypes' => array_keys(Campaign::GAME_SYSTEMS),
            'creationOptions' => collect(Campaign::GAME_SYSTEMS)->map(function (string $theme, string $system): array {
                $preview = new Campaign(['game_type' => $system]);

                return [
                    'editions' => NpcGameSheet::editions($system),
                    'theme' => $theme,
                    'imageUrl' => $preview->defaultImagePath(),
                    'frames' => collect(Campaign::framesFor($system))->mapWithKeys(function (string $frame) use ($preview): array {
                        $preview->frame = $frame;

                        return [$frame => $preview->illustratedFramePath()];
                    })->all(),
                ];
            })->all(),
            'generateUrl' => Gate::allows('create', Campaign::class) ? route('campaigns.generate', absolute: false) : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function campaignCard(Campaign $campaign): array
    {
        return [
            ...$this->campaignArtwork($campaign),
            'role' => $campaign->pivot->role,
            'members_count' => $campaign->members_count,
        ];
    }

    /** @return array<string, mixed> */
    private function campaignArtwork(Campaign $campaign, bool $isMember = true): array
    {
        return [
            'id' => $campaign->id,
            'name' => $campaign->name,
            'game_type' => $campaign->game_type,
            'theme' => $campaign->gameTheme(),
            'frame' => $campaign->frame,
            'frame_image' => $campaign->illustratedFramePath(),
            'image_url' => ($isMember ? $campaign->mapImageUrl() : null) ?? $campaign->defaultImagePath(),
        ];
    }

    public function showPlace(Campaign $campaign, int $place): InertiaResponse
    {
        return $this->show($campaign, 'places', $place);
    }

    public function showQuest(Campaign $campaign, int $quest): InertiaResponse
    {
        return $this->show($campaign, 'quests', $quest);
    }

    public function show(Campaign $campaign, string $section = 'overview', ?int $itemId = null): InertiaResponse
    {
        Gate::authorize('view', $campaign);

        $campaign->load('members');
        $canEdit = Gate::allows('update', $campaign);
        $canGenerateQuest = Gate::allows('generateQuest', $campaign);
        $theme = $campaign->gameTheme();
        $defaultQuestImage = Quest::defaultImagePath($theme);
        $mapUrl = $campaign->mapImageUrl();
        $showQuestImages = in_array($section, ['overview', 'quests'], true);
        $questColumns = ['id', 'title', 'summary', 'status', 'ai_generated', 'ai_image_generated'];
        if ($showQuestImages) {
            array_push($questColumns, 'image_path', 'image_settings');
        }
        if ($canGenerateQuest && $section === 'quests') {
            $questColumns[] = 'details';
        }
        $quests = $campaign->quests()
            ->whereIn('status', $canGenerateQuest && ($showQuestImages || $section === 'places') ? ['proposed', 'saved'] : ['saved'])
            ->latest('id')
            ->get($questColumns);
        // Select private text only for a campaign master. Private-only entries
        // are also absent from the participant's response.
        $notes = $campaign->notes()->latest('id');
        if (! $canEdit) {
            $notes->whereNotNull('public_text');
        }
        $noteColumns = ['id', 'public_text', 'created_at', 'campaign_place_id', 'game_session_id'];
        if ($canEdit) {
            $noteColumns[] = 'private_text';
        }
        $visibleNotes = $notes->get($noteColumns);
        $visibleNoteIds = $visibleNotes->modelKeys();
        $placeColumns = ['id', 'name', 'description', 'ai_generated', 'ai_image_generated'];
        $showPlaceImages = in_array($section, ['overview', 'places'], true);
        if ($showPlaceImages) {
            $placeColumns[] = 'image_path';
        }
        if ($section === 'places') {
            array_push($placeColumns, 'type', 'status', 'summary', 'details');
            if ($canEdit) {
                $placeColumns[] = 'private_details';
            }
        }
        $places = $campaign->places()->orderBy('name')->get($placeColumns);
        $sectionItem = null;
        if ($itemId !== null) {
            $item = $section === 'places' ? $places->find($itemId) : $quests->find($itemId);
            abort_if($item === null, 404);
            $sectionItem = [
                'id' => $item->getKey(),
                'name' => $item instanceof Quest ? $item->title : $item->name,
            ];
        }
        $visibleQuestIds = $quests->pluck('id')->all();
        $sessionTimeline = [];
        $nextSessionId = null;
        if ($section === 'overview') {
            $placesById = $places->keyBy('id');
            $nextSessionId = $campaign->gameSessions()->upcoming()
                ->orderBy('played_at')->orderBy('id')->value('id');
            $notesBySession = $visibleNotes->whereNotNull('game_session_id')->reverse()->groupBy('game_session_id');
            $sessionColumns = ['id', 'played_at', 'ends_at', 'timezone', 'title', 'number', 'status', 'type', 'location', 'description'];
            if ($canEdit) {
                $sessionColumns[] = 'notes';
            }
            $sessionTimeline = $campaign->gameSessions()
                ->orderBy('played_at')
                ->orderBy('id')
                ->get($sessionColumns)
                ->values()
                ->map(function ($session, int $index) use ($notesBySession, $placesById, $campaign, $canEdit): array {
                    $start = $session->localStart();
                    $end = $session->localEnd();
                    $entries = $notesBySession->get($session->id, collect());
                    $linkedPlaces = $entries->pluck('campaign_place_id')->filter()->unique()
                        ->map(fn ($id) => $placesById->get($id))
                        ->filter()
                        ->map(fn (CampaignPlace $place): array => [
                            'id' => $place->id,
                            'name' => $place->name,
                            'url' => route('campaigns.places.show', [$campaign, $place], false),
                        ])->values();

                    return [
                        'id' => $session->id,
                        'number' => $session->number ?? ($session->title === null ? $index + 1 : null),
                        'title' => $session->title,
                        'date' => $start->toDateString(),
                        'start_time' => $start->format('H:i'),
                        'end_time' => $end?->format('H:i'),
                        'end_date' => $end?->toDateString(),
                        'type' => $session->type,
                        'location' => $session->location,
                        'status' => $session->effectiveStatus()->value,
                        'status_label' => $session->effectiveStatus()->label(),
                        'description' => $session->description,
                        'url' => route('calendar', ['session' => $session->id], false),
                        'notes' => $entries->map(fn ($note): array => $note->only(
                            $canEdit ? ['id', 'public_text', 'private_text'] : ['id', 'public_text'],
                        ))->values(),
                        'places' => $linkedPlaces,
                        ...($canEdit ? ['private_notes' => $session->notes] : []),
                    ];
                });
        }

        return Inertia::render('Campaigns/Show', [
            'section' => $section,
            'sectionItem' => $sectionItem,
            'entryNpcs' => $sectionItem === null ? null : $this->entryNpcs(
                $campaign,
                $section,
                $sectionItem['id'],
                $section === 'places' ? $canEdit : $canGenerateQuest,
            ),
            'placeGenerationPricing' => $canEdit && $section === 'places'
                ? app(PlaceGenerationPricing::class)->quote()
                : null,
            'questGenerationPricing' => $canGenerateQuest && $section === 'quests'
                ? app(PlaceGenerationPricing::class)->quote()
                : null,
            'placeGenerationContext' => $canEdit && $section === 'places' ? [
                'name' => $campaign->name,
                'gameType' => $campaign->game_type,
                'description' => $campaign->description,
                'context' => $campaign->context,
                'includeThemes' => $campaign->settings['include_themes'] ?? null,
                'avoidThemes' => $campaign->settings['avoid_themes'] ?? null,
            ] : null,
            'npcRulesetOptions' => $section === 'overview' && $canEdit ? NpcGameSheet::editions($campaign->game_type) : [],
            'npcDefaultRuleset' => $section === 'overview' && $canEdit ? NpcGameSheet::active($campaign) : null,
            'theme' => $theme,
            'defaultQuestImage' => $defaultQuestImage,
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'context' => $campaign->context,
                'game_type' => $campaign->game_type,
                'settings' => $canEdit && $section === 'overview' ? $campaign->settings : null,
                'map_mode' => $campaign->settings['map_mode'] ?? null,
                'map_url' => $mapUrl,
                'ai_generated' => $campaign->ai_generated,
                'ai_image_generated' => $campaign->ai_image_generated,
                'image_url' => $mapUrl ?? $campaign->defaultImagePath(),
                'characters' => $section === 'places' || ($canGenerateQuest && $section === 'quests')
                    ? $campaign->characters()->orderBy('name')->get($canEdit && $section === 'places' && $itemId !== null ? ['id', 'name', 'description'] : ['id', 'name'])
                    : [],
                'quests' => $quests->map(function (Quest $quest) use ($campaign, $canGenerateQuest, $section, $showQuestImages, $defaultQuestImage): array {
                    $data = $quest->toArray();
                    unset($data['image_path'], $data['image_settings']);
                    if ($showQuestImages) {
                        $data['image_url'] = $quest->image_path && Storage::disk('local')->exists($quest->image_path)
                            ? route('campaigns.quests.image', [
                                'campaign' => $campaign,
                                'quest' => $quest,
                                'v' => sha1($quest->image_path),
                            ], false)
                            : $defaultQuestImage;
                    }
                    if ($canGenerateQuest && $section === 'quests') {
                        $data['image_settings'] = $quest->image_settings;
                        if ($quest->status === 'proposed') {
                            $data['save_url'] = route('campaigns.quests.save', [$campaign, $quest], false);
                        } else {
                            $data['image_update_url'] = route('campaigns.quests.image.update', [$campaign, $quest], false);
                        }
                    }

                    return $data;
                }),
                'places' => $places->map(function (CampaignPlace $place) use ($campaign, $section, $canEdit, $visibleQuestIds, $visibleNoteIds, $itemId, $showPlaceImages): array {
                    $data = $place->toArray();
                    unset($data['image_path']);
                    if ($showPlaceImages && $place->image_path) {
                        $data['image_url'] = route('campaigns.places.image', [
                            'campaign' => $campaign,
                            'place' => $place,
                            'v' => sha1($place->image_path),
                        ], false);
                    }
                    if ($section !== 'places') {
                        return $data;
                    }

                    if (! $canEdit && isset($data['details']['quest_ids'])) {
                        $data['details']['quest_ids'] = array_values(array_intersect(
                            $data['details']['quest_ids'],
                            $visibleQuestIds,
                        ));
                    }
                    if (! $canEdit && isset($data['details']['note_ids'])) {
                        $data['details']['note_ids'] = array_values(array_intersect($data['details']['note_ids'], $visibleNoteIds));
                    }
                    if ($canEdit) {
                        $data['update_url'] = route('campaigns.places.update', [$campaign, $place], false);
                        if ($itemId === $place->getKey()) {
                            $data['activity_url'] = route('campaigns.places.activity', [$campaign, $place], false);
                        }
                    }

                    return $data;
                }),
                'game_sessions' => in_array($section, ['places', 'notes'], true)
                    ? $campaign->gameSessions()->latest('played_at')->get(['id', 'played_at'])
                    : [],
                'session_timeline' => $sessionTimeline,
                'next_session_id' => $nextSessionId,
                'notes' => $visibleNotes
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
                    'avatar' => $member->avatar ?? null,
                    'avatar_preference' => $member->avatar_preference ?? null,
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
                'generatePlace' => $canEdit && $section === 'places' ? route('campaigns.places.generate', $campaign, false) : null,
                'generateQuest' => $canGenerateQuest && $section === 'quests' ? route('campaigns.quests.generate', $campaign, false) : null,
                'deleteCampaign' => Gate::allows('delete', $campaign) ? route('campaigns.destroy', $campaign, false) : null,
            ],
        ]);
    }

    public function store(CampaignSettingsRequest $request): RedirectResponse
    {
        $campaign = $this->persistCampaign($request);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La campagne a bien été créée.',
        ]);

        return to_route('campaigns.show', $campaign);
    }

    public function update(CampaignSettingsRequest $request, Campaign $campaign): RedirectResponse
    {
        $this->persistCampaign($request, $campaign);

        return back();
    }

    /** @return array<string, mixed> */
    private function entryNpcs(Campaign $campaign, string $kind, int $entry, bool $canManage): array
    {
        $target = ($kind === 'places' ? $campaign->places() : $campaign->quests())
            ->findOrFail($entry, ['id', 'details']);
        $ids = $target->details['character_ids'] ?? [];
        $route = ['campaign' => $campaign, 'kind' => $kind, 'entry' => $entry];
        $columns = ['id', 'name', 'description', 'profile', 'ai_generated', 'ai_sheet_generated'];
        if ($canManage) {
            array_push($columns, 'secrets', 'game_sheet');
        }

        return [
            'fields' => Character::PROFILE_FIELDS,
            'linked' => $campaign->characters()->whereKey($ids)->orderBy('name')
                ->select($columns)->selectRaw('case when game_sheet is null then 0 else 1 end as has_game_sheet')
                ->get()
                ->map(fn (Character $character): array => [
                    'id' => $character->id,
                    'name' => $character->name,
                    'description' => $canManage || $character->profile !== null ? $character->description : null,
                    'profile' => $character->profile,
                    'ai_generated' => $character->ai_generated,
                    'ai_sheet_generated' => $canManage && $character->ai_sheet_generated,
                    'hasGameSheet' => (bool) $character->getAttribute('has_game_sheet'),
                    ...($canManage ? [
                        'secrets' => $character->secrets,
                        'game_sheet' => NpcGameSheet::present($character->game_sheet),
                        'generateSheetUrl' => route('campaigns.npcs.generate-sheet', [...$route, 'character' => $character], false),
                        'gameSheetUrl' => route('campaigns.npcs.game-sheet', [...$route, 'character' => $character], false),
                        'detachUrl' => route('campaigns.npcs.detach', [...$route, 'character' => $character], false),
                    ] : []),
                ]),
            'manage' => $canManage ? [
                'generateUrl' => route('campaigns.npcs.generate', $route, false),
                'storeUrl' => route('campaigns.npcs.store', $route, false),
                'attachUrl' => route('campaigns.npcs.attach', $route, false),
                'existing' => $campaign->characters()->whereNotIn('id', $ids)->orderBy('name')->get(['id', 'name']),
                'max' => CampaignNpcController::MAX_BATCH,
                'roles' => CampaignNpcController::ROLES,
                'detailLevels' => CampaignNpcController::DETAIL_LEVELS,
                'ruleset' => NpcGameSheet::active($campaign),
                'schemas' => NpcGameSheet::schemas($campaign),
            ] : null,
        ];
    }

    public function map(Campaign $campaign): StreamedResponse
    {
        Gate::authorize('view', $campaign);
        $disk = Storage::disk('local');
        abort_unless($campaign->map_path && $disk->exists($campaign->map_path), 404);

        return $disk->response($campaign->map_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateBannerImage(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('update', $campaign);
        $data = $request->validate([
            'image_file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $newPath = $data['image_file']->store('campaign-maps', 'local');
        $aiImage = AiProvenance::isGeneratedImage($request, "campaign:$campaign->id", $data['image_file'])
            || AiProvenance::isGeneratedImage($request, 'campaign', $data['image_file']);
        if (! $newPath) {
            throw ValidationException::withMessages([
                'image_file' => 'L’image de campagne n’a pas pu être enregistrée.',
            ]);
        }

        $oldPath = DB::transaction(function () use ($campaign, $newPath, $aiImage): ?string {
            $saved = Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
            $oldPath = $saved->map_path;
            $saved->map_path = $newPath;
            $saved->ai_image_generated = $aiImage;
            $saved->save();

            return $oldPath;
        });

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return back();
    }

    private function persistCampaign(CampaignSettingsRequest $request, ?Campaign $campaign = null): Campaign
    {
        $data = $request->validated();
        $file = $data['map_file'] ?? null;
        unset($data['map_file']);
        $data['context'] ??= '';
        if (AiProvenance::verifies($request, 'campaign')) {
            $data['ai_generated'] = true;
        }
        if ($file !== null) {
            $data['ai_image_generated'] = AiProvenance::isGeneratedImage($request, 'campaign', $file);
        }

        $newPath = $file?->store('campaign-maps', 'local');
        if ($file && ! $newPath) {
            throw ValidationException::withMessages(['map_file' => 'Le fichier de carte n’a pas pu être enregistré.']);
        }

        try {
            [$saved, $oldPath] = DB::transaction(function () use ($request, $campaign, $data, $newPath): array {
                if (! $campaign) {
                    $creator = $request->user();
                    $saved = Campaign::create([
                        ...$data,
                        'created_by' => $creator->getKey(),
                        'frame' => $data['frame'] ?? Campaign::randomFrame($data['game_type'] ?? null),
                        'map_path' => $newPath,
                    ]);
                    $saved->members()->attach($creator, ['role' => CampaignRole::GameMaster->value]);

                    return [$saved, null];
                }

                $saved = Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
                $oldPath = $saved->map_path;
                $mode = $data['settings']['map_mode'] ?? null;
                if ($mode === 'upload' && ! $newPath && ! $oldPath) {
                    throw ValidationException::withMessages(['map_file' => 'Choisissez une image pour la carte.']);
                }

                if ($mode !== null) {
                    $data['map_path'] = $mode === 'upload' ? ($newPath ?? $oldPath) : null;
                    if ($data['map_path'] === null) {
                        $data['ai_image_generated'] = false;
                    }
                }
                $saved->update($data);

                return [$saved, $oldPath];
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            throw $exception;
        }

        if ($oldPath && $oldPath !== $saved->map_path) {
            Storage::disk('local')->delete($oldPath);
        }

        return $saved;
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        Gate::authorize('delete', $campaign);
        $images = $campaign->mediaPaths();
        $campaign->delete();
        if ($images !== []) {
            Storage::disk('local')->delete($images);
        }

        return to_route('campaigns.index');
    }
}
