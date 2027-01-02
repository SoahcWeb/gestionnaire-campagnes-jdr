<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Services\AiProvenance;
use App\Services\OpenRouterImageGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CampaignImageGenerationController extends Controller
{
    public function campaign(Request $request, OpenRouterImageGenerator $generator): Response
    {
        Gate::authorize('create', Campaign::class);

        return $this->preview($request, $generator, 'campaign');
    }

    public function content(Request $request, Campaign $campaign, string $kind, OpenRouterImageGenerator $generator): Response
    {
        Gate::authorize($kind === 'quest' ? 'generateQuest' : 'update', $campaign);

        return $this->preview($request, $generator, $kind, $campaign);
    }

    private function preview(Request $request, OpenRouterImageGenerator $generator, string $kind, ?Campaign $campaign = null): Response
    {
        $data = $request->validate([
            'item_id' => [$kind === 'campaign' ? 'prohibited' : 'nullable', 'integer', 'min:1'],
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1500'],
            'context' => ['nullable', 'string', 'max:1000'],
            'type' => ['nullable', 'string', 'max:80'],
            'ambience' => ['nullable', 'string', 'max:500'],
            'region' => ['nullable', 'string', 'max:255'],
            'themes' => ['nullable', 'string', 'max:750'],
            'avoid_themes' => ['nullable', 'string', 'max:750'],
            'scene' => ['nullable', 'string', 'max:750'],
            'style' => ['nullable', 'string', 'max:255'],
            'game_type' => ['nullable', Rule::in(array_keys(Campaign::GAME_SYSTEMS))],
            'start_place_id' => [$kind === 'quest' ? 'nullable' : 'prohibited', 'integer', 'min:1'],
            'direction' => ['nullable', 'string', 'max:500'],
        ]);

        $item = null;
        if (isset($data['item_id']) && $campaign) {
            $item = $kind === 'place'
                ? $campaign->places()->findOrFail($data['item_id'])
                : $campaign->quests()->findOrFail($data['item_id']);
        }
        $startId = $data['start_place_id'] ?? ($kind === 'quest' ? data_get($item, 'details.start_place_id') : null);
        $start = $campaign && is_numeric($startId)
            ? $campaign->places()->whereKey((int) $startId)->first()
            : null;
        abort_if(isset($data['start_place_id']) && $start === null, 422, 'Le lieu associé doit appartenir à cette campagne.');

        $system = $campaign ? $campaign->game_type : ($data['game_type'] ?? null);
        $theme = match ($system) {
            'Dungeons & Dragons 5e', 'AD&D' => 'Fantasy médiévale immersive, architecture fantastique, composition de bannière.',
            'L’Appel de Cthulhu' => 'Horreur cosmique, atmosphère mystérieuse et palette sourde. Évoquer les années 1920 si l’époque s’y prête.',
            'Vampire : la Mascarade' => 'Horreur gothique, ambiance sombre, éclairage contrasté, architecture adaptée à l’époque.',
            default => 'Adapter la palette, l’architecture et l’époque au contexte.',
        };
        $context = [
            'Campagne' => $campaign?->name,
            'Système de jeu' => $system,
            'Description de campagne' => $campaign?->description,
            'Sujet' => $data['name'] ?? data_get($item, $kind === 'quest' ? 'title' : 'name'),
            'Type' => $data['type'] ?? ($kind === 'place' ? data_get($item, 'type') : null),
            'Description' => $data['description'] ?? data_get($item, 'summary')
                ?? ($kind === 'place' ? data_get($item, 'description') : null),
            'Contexte visuel' => $kind === 'campaign' ? ($data['context'] ?? null) : null,
            'Ambiance' => $kind === 'place' ? ($data['ambience'] ?? data_get($item, 'details.ambience')) : null,
            'Région' => $kind === 'place' ? ($data['region'] ?? data_get($item, 'details.region')) : null,
            'Thèmes' => $data['themes'] ?? ($campaign?->settings['include_themes'] ?? null),
            'Thèmes à éviter' => $data['avoid_themes'] ?? ($campaign?->settings['avoid_themes'] ?? null),
            'Lieu associé' => $start?->name,
            'Scène à illustrer' => $data['scene'] ?? null,
            'Style visuel' => $data['style'] ?? null,
            'Indications artistiques' => $data['direction'] ?? null,
        ];
        $subject = match ($kind) {
            'campaign' => 'Carte illustrée ou vue d’ensemble du monde',
            'place' => 'Illustration du lieu et de son environnement',
            'quest' => 'Illustration évocatrice d’une quête, sans révéler ses secrets',
            default => abort(404),
        };
        $prompt = "$subject pour un jeu de rôle. $theme Sans texte, lettres, logo, bouton, bordure décorative ni cadre. Sujet principal lisible au centre.";
        foreach ($context as $label => $value) {
            if (is_string($value) && trim($value) !== '') {
                $prompt .= "\n$label : ".Str::limit($value, 650);
            }
        }

        $image = $generator->generate($prompt, $kind === 'place' ? '16:9' : '3:2', $kind, $campaign?->id);
        AiProvenance::rememberImage($request, $campaign === null ? $kind : "$kind:$campaign->id", $image['bytes']);

        return response($image['bytes'], 200, [
            'Content-Type' => $image['mime'],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
