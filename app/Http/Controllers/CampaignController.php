<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Http\Requests\CampaignSettingsRequest;
use App\Models\Campaign;
use App\Models\CampaignPlace;
use App\Models\Quest;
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
            ->withCount('members')
            ->orderBy('campaigns.name')
            ->get()
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'role' => $campaign->pivot->role,
                'game_type' => $campaign->game_type,
                'theme' => $campaign->gameTheme(),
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
                ->get(['campaigns.id', 'campaigns.name', 'campaigns.frame', 'campaigns.game_type'])
                ->map(fn (Campaign $campaign): array => [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'theme' => $campaign->gameTheme(),
                    'frame' => $campaign->frame,
                ]),
            'gameTypes' => array_keys(Campaign::GAME_SYSTEMS),
            'generateUrl' => Gate::allows('create', Campaign::class) ? route('campaigns.generate', absolute: false) : null,
        ]);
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
        $defaultQuestImage = Quest::defaultImagePaths($theme)[0];
        $showQuestImages = in_array($section, ['overview', 'quests'], true);
        $questColumns = ['id', 'title', 'summary', 'status'];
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
        $placeColumns = ['id', 'name', 'description'];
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

        return Inertia::render('Campaigns/Show', [
            'section' => $section,
            'sectionItem' => $sectionItem,
            'placeGenerationContext' => $canEdit && $section === 'places' ? [
                'name' => $campaign->name,
                'gameType' => $campaign->game_type,
                'description' => $campaign->description,
                'context' => $campaign->context,
                'includeThemes' => $campaign->settings['include_themes'] ?? null,
                'avoidThemes' => $campaign->settings['avoid_themes'] ?? null,
            ] : null,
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
                'map_url' => $campaign->map_path
                    ? route('campaigns.map', ['campaign' => $campaign, 'v' => sha1($campaign->map_path)], false)
                    : null,
                'characters' => $section === 'places' || ($canGenerateQuest && $section === 'quests')
                    ? $campaign->characters()->orderBy('name')->get($canEdit && $section === 'places' && $itemId !== null ? ['id', 'name', 'description'] : ['id', 'name'])
                    : [],
                'quests' => $quests->map(function (Quest $quest) use ($campaign, $canGenerateQuest, $section, $showQuestImages, $defaultQuestImage): array {
                    $data = $quest->toArray();
                    unset($data['image_path'], $data['image_settings']);
                    if ($showQuestImages) {
                        $data['image_url'] = $quest->image_path
                            ? route('campaigns.quests.image', [
                                'campaign' => $campaign,
                                'quest' => $quest,
                                'v' => sha1($quest->image_path),
                            ], false)
                            : ($quest->image_settings['default_path'] ?? $defaultQuestImage);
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

    private function persistCampaign(CampaignSettingsRequest $request, ?Campaign $campaign = null): Campaign
    {
        $data = $request->validated();
        $file = $data['map_file'] ?? null;
        unset($data['map_file']);
        $data['context'] ??= '';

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
                        'frame' => Campaign::FRAMES[array_rand(Campaign::FRAMES)],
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
        $images = [
            ...$campaign->quests()->whereNotNull('image_path')->pluck('image_path')->all(),
            ...$campaign->places()->whereNotNull('image_path')->pluck('image_path')->all(),
        ];
        if ($campaign->map_path) {
            $images[] = $campaign->map_path;
        }
        $campaign->delete();
        if ($images !== []) {
            Storage::disk('local')->delete($images);
        }

        return to_route('campaigns.index');
    }
}
