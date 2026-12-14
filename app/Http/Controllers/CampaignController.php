<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Http\Requests\CampaignSettingsRequest;
use App\Models\Campaign;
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
            'gameTypes' => array_keys(Campaign::GAME_SYSTEMS),
        ]);
    }

    public function show(Campaign $campaign, string $section = 'overview'): InertiaResponse
    {
        Gate::authorize('view', $campaign);

        $campaign->load('members');
        $canEdit = Gate::allows('update', $campaign);
        $canGenerateQuest = Gate::allows('generateQuest', $campaign);
        $quests = $campaign->quests()
            ->whereIn('status', $canGenerateQuest && $section === 'quests' ? ['proposed', 'saved'] : ['saved'])
            ->latest('id')
            ->get($canGenerateQuest && $section === 'quests'
                ? ['id', 'title', 'summary', 'status', 'details']
                : ['id', 'title', 'summary', 'status']);
        // Select private text only for a campaign master. Private-only entries
        // are also absent from the participant's response.
        $notes = $campaign->notes()->latest('id');
        if (! $canEdit) {
            $notes->whereNotNull('public_text');
        }

        return Inertia::render('Campaigns/Show', [
            'section' => $section,
            'theme' => $campaign->gameTheme(),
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
                'characters' => $canGenerateQuest && $section === 'quests'
                    ? $campaign->characters()->orderBy('name')->get(['id', 'name'])
                    : [],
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

    public function generateQuest(Campaign $campaign): never
    {
        Gate::authorize('generateQuest', $campaign);

        abort(501, 'La génération de quête n’est pas encore disponible.');
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        Gate::authorize('delete', $campaign);
        $campaign->delete();
        if ($campaign->map_path) {
            Storage::disk('local')->delete($campaign->map_path);
        }

        return to_route('campaigns.index');
    }
}
