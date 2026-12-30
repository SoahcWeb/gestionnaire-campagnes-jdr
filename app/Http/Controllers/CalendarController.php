<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Enums\GameSessionStatus;
use App\Models\Campaign;
use App\Models\GameSession;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $campaigns = $request->user()->campaigns()->orderBy('campaigns.name')->get();
        $editable = $campaigns->filter(fn (Campaign $campaign) => $campaign->pivot->role === CampaignRole::GameMaster->value);
        $campaignsById = $campaigns->keyBy('id');
        $editableById = $editable->keyBy('id');
        $sessions = GameSession::query()
            ->whereIn('campaign_id', $campaigns->modelKeys())
            ->orderBy('played_at')->orderBy('id')->get()
            ->map(function (GameSession $session) use ($campaignsById, $editableById): array {
                $campaign = $campaignsById->get($session->campaign_id);
                $canEdit = $editableById->has($campaign->id);
                $start = $session->localStart();
                $end = $session->localEnd();

                return [
                    'id' => $session->id,
                    'campaign_id' => $campaign->id,
                    'title' => $session->title,
                    'number' => $session->number,
                    'date' => $start->toDateString(),
                    'start_time' => $start->format('H:i'),
                    'end_time' => $end?->format('H:i'),
                    'end_date' => $end?->toDateString(),
                    'duration' => $session->ends_at === null ? null : (int) $session->played_at->diffInMinutes($session->ends_at),
                    'timezone' => $session->timezone,
                    'status' => $session->effectiveStatus()->value,
                    'type' => $session->type,
                    'location' => $session->location,
                    'description' => $session->description,
                    'participant_count' => $session->participant_count,
                    'can_edit' => $canEdit,
                    ...($canEdit ? ['notes' => $session->notes] : []),
                ];
            });

        return Inertia::render('Calendar', [
            'sessions' => $sessions,
            'campaigns' => $campaigns->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'game_type' => $campaign->game_type,
                'image' => $campaign->mapImageUrl()
                    ?? '/images/campaigns/page-backgrounds/overview-background-'.Campaign::artworkForTheme($campaign->gameTheme()).'.webp',
                'url' => route('campaigns.show', $campaign, false),
                'can_edit' => $editableById->has($campaign->id),
            ]),
            'statuses' => collect(GameSessionStatus::cases())->mapWithKeys(fn (GameSessionStatus $status) => [$status->value => $status->label()]),
            'timezones' => timezone_identifiers_list(),
            'initialCampaign' => $editableById->has($request->integer('campaign')) ? $request->integer('campaign') : null,
            'initialSession' => $request->integer('session') ?: null,
            'openCreate' => $request->boolean('create'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['campaign_id' => ['required', 'integer', 'exists:campaigns,id']]);
        $campaign = Campaign::findOrFail($request->integer('campaign_id'));
        Gate::authorize('update', $campaign);

        $session = $campaign->gameSessions()->create($this->validatedSession($request));

        if ($request->boolean('return_to_campaign')) {
            return to_route('campaigns.show', $campaign);
        }

        return to_route('calendar', ['session' => $session->id]);
    }

    public function update(Request $request, GameSession $session): RedirectResponse
    {
        Gate::authorize('update', $session->campaign);
        $request->validate(['campaign_id' => ['required', 'integer', Rule::in([$session->campaign_id])]]);
        $session->update($this->validatedSession($request));

        return to_route('calendar', ['session' => $session->id]);
    }

    /** @return array{timezone: string, status: value-of<GameSessionStatus>, title?: string|null, number?: int|numeric-string|null, type?: 'in_person'|'online'|'hybrid'|null, location?: string|null, description?: string|null, notes?: string|null, participant_count?: int|numeric-string|null, played_at: CarbonImmutable, ends_at: CarbonImmutable|null} */
    private function validatedSession(Request $request): array
    {
        $data = $request->validate([
            'title' => ['nullable', 'required_without:number', 'string', 'max:255'],
            'number' => ['nullable', 'required_without:title', 'integer', 'min:1', 'max:999999'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'different:start_time'],
            'timezone' => ['required', 'timezone'],
            'status' => ['required', Rule::enum(GameSessionStatus::class)],
            'type' => ['nullable', Rule::in(['in_person', 'online', 'hybrid'])],
            'location' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'participant_count' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'required_without' => 'Renseignez le titre ou le numéro de séance.',
            'date_format' => 'La date ou l’heure saisie est invalide.',
            'timezone' => 'Choisissez un fuseau horaire valide.',
            'end_time.different' => 'L’heure de fin doit être différente de l’heure de début.',
            'status.enum' => 'Choisissez un statut valide.',
        ]);

        $date = $data['date'];
        $start = $this->localTime($date, $data['start_time'], $data['timezone'], 'start_time');
        $end = null;
        if (isset($data['end_time'])) {
            $endDate = $data['end_time'] < $data['start_time']
                ? CarbonImmutable::parse($date, 'UTC')->addDay()->toDateString()
                : $date;
            $end = $this->localTime($endDate, $data['end_time'], $data['timezone'], 'end_time');
        }

        return [
            'timezone' => $data['timezone'],
            'status' => GameSessionStatus::from($data['status'])->value,
            'played_at' => $start->utc(),
            'ends_at' => $end?->utc(),
            ...(array_key_exists('title', $data) ? ['title' => $data['title']] : []),
            ...(array_key_exists('number', $data) ? ['number' => $data['number']] : []),
            ...(array_key_exists('type', $data) ? ['type' => $data['type']] : []),
            ...(array_key_exists('location', $data) ? ['location' => $data['location']] : []),
            ...(array_key_exists('description', $data) ? ['description' => $data['description']] : []),
            ...(array_key_exists('notes', $data) ? ['notes' => $data['notes']] : []),
            ...(array_key_exists('participant_count', $data) ? ['participant_count' => $data['participant_count']] : []),
        ];
    }

    private function localTime(string $date, string $time, string $timezone, string $field): CarbonImmutable
    {
        $local = CarbonImmutable::createFromFormat('!Y-m-d H:i', "$date $time", $timezone);
        if (! $local || $local->format('Y-m-d H:i') !== "$date $time") {
            throw ValidationException::withMessages([$field => 'Cette heure locale n’existe pas dans le fuseau sélectionné.']);
        }

        return $local;
    }
}
