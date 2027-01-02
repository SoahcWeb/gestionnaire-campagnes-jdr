<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CampaignGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.openrouter.key' => 'fake',
            'services.openrouter.model' => 'deepseek/deepseek-v4.1-flash-1017',
            'inertia.ssr.enabled' => false,
        ]);
        Http::preventStrayRequests();
    }

    public function test_campaign_proposal_uses_the_selected_system_and_is_saved_only_after_review(): void
    {
        $user = User::factory()->create();
        $this->fakeProposal([
            'name' => 'Le royaume des brumes',
            'description' => 'Un royaume isolé',
            'context' => 'La disparition du soleil',
            'game_type' => 'Vampire : la Mascarade',
            'settings' => ['house_rules' => 'Le voyage compte double', 'map_mode' => 'generate'],
        ]);
        $response = $this->actingAs($user)->postJson(route('campaigns.generate'), [
            'idea' => 'Un royaume sombre',
            'game_type' => 'Dungeons & Dragons 5e',
        ])->assertOk()
            ->assertJsonPath('proposal.game_type', 'Dungeons & Dragons 5e')
            ->assertJsonPath('proposal.settings.map_mode', 'none');
        $proposal = $response->json('proposal');
        $this->assertDatabaseCount('campaigns', 0);

        $proposal['name'] = 'Le royaume du couchant';
        $saved = $this->post(route('campaigns.store'), [...$proposal, 'ai_proof' => $response->json('ai_proof')]);
        $campaign = Campaign::sole();
        $url = route('campaigns.show', $campaign);
        $saved->assertRedirect($url);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('campaign.name', 'Le royaume du couchant')
            ->where('campaign.ai_generated', true)
            ->where('campaign.context', 'La disparition du soleil')
            ->where('campaign.settings.house_rules', 'Le voyage compte double'));
    }

    public function test_place_proposal_can_be_edited_and_saved_to_its_campaign(): void
    {
        [$campaign, $gm, $player] = $this->campaign();
        $npc = $campaign->characters()->create(['name' => 'La gardienne']);
        $campaign->notes()->create(['public_text' => 'La cloche a disparu.', 'private_text' => 'Secret de séance']);
        $this->fakeProposal([
            'name' => 'Le phare',
            'type' => 'building',
            'summary' => 'Une tour de granit',
            'description' => 'Vous sentez les embruns.',
            'details' => [
                'ambience' => 'Brume',
                'access' => 'Par le quai',
                'points_of_interest' => [['name' => 'Lanterne']],
                'character_ids' => [$npc->getKey()],
            ],
            'private_details' => ['dangers' => 'Escalier instable', 'secrets' => 'Un passage caché'],
        ]);

        $this->actingAs($gm)->get(route('campaigns.places.index', $campaign))->assertOk();
        Http::assertNothingSent();
        $proposal = $this->postJson(route('campaigns.places.generate', $campaign), ['idea' => 'Un phare sur le port'])
            ->assertOk()
            ->assertJsonPath('proposal.status', 'undiscovered')
            ->assertJsonPath('proposal.details.points_of_interest.0.name', 'Lanterne')
            ->assertJsonPath('proposal.details.character_ids.0', $npc->getKey())
            ->json('proposal');
        $this->assertDatabaseCount('campaign_places', 0);
        Http::assertSent(function (Request $request): bool {
            $data = $request->data();
            $context = $data['messages'][1]['content'];

            return $request->hasHeader('Authorization', 'Bearer fake')
                && $data['model'] === 'deepseek/deepseek-v4.1-flash-1017'
                && $data['response_format'] === ['type' => 'json_object']
                && $data['provider'] === ['require_parameters' => true]
                && str_contains($context, 'La campagne des brumes')
                && str_contains($context, 'Vampire : la Mascarade')
                && str_contains($context, 'Aucun jet de perception')
                && str_contains($context, 'La cloche a disparu.')
                && ! str_contains($context, 'Secret de séance');
        });

        $proposal['name'] = 'Le phare des brumes';
        $proposal['details']['points_of_interest'][] = ['name' => 'Jetée'];
        $saved = $this->post(route('campaigns.places.store', $campaign), $proposal);
        $place = $campaign->places()->sole();
        $url = route('campaigns.places.show', [$campaign, $place]);
        $saved->assertRedirect($url);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('sectionItem.name', 'Le phare des brumes')
            ->where('campaign.places.0.summary', 'Une tour de granit')
            ->where('campaign.places.0.description', 'Vous sentez les embruns.')
            ->where('campaign.places.0.details.access', 'Par le quai')
            ->where('campaign.places.0.details.ambience', 'Brume')
            ->where('campaign.places.0.details.points_of_interest.1.name', 'Jetée')
            ->where('campaign.places.0.private_details.secrets', 'Un passage caché')
            ->where('campaign.places.0.private_details.dangers', 'Escalier instable')
            ->where('campaign.characters.0.name', 'La gardienne'));
        $this->actingAs($player)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('campaign.places.0.summary', 'Une tour de granit')
            ->missing('campaign.places.0.private_details'));
    }

    public function test_quest_proposal_uses_selected_participants_and_can_be_published_explicitly(): void
    {
        [$campaign, $gm, $player] = $this->campaign();
        $place = $campaign->places()->create(['name' => 'Le port']);
        $participant = $campaign->characters()->create(['name' => 'Alix', 'description' => 'Experte en navigation']);
        $this->fakeProposal([
            'title' => 'La disparition',
            'summary' => 'Cherchez la cloche.',
            'details' => [
                'type' => 'investigation', 'objective' => 'Interroger la gardienne',
                'difficulty' => 'Modérée', 'private_notes' => 'La gardienne a pris la cloche',
                'start_place_id' => $place->getKey(), 'character_ids' => [$participant->getKey()],
            ],
        ]);

        $proposal = $this->actingAs($gm)->postJson(route('campaigns.quests.generate', $campaign), [
            'participant_ids' => [$participant->getKey()],
            'party_details' => 'Deux personnages débutants',
        ])->assertOk()->assertJsonPath('proposal.status', 'proposed')->json('proposal');
        $this->assertDatabaseCount('quests', 0);
        Http::assertSent(function (Request $request): bool {
            $prompt = json_decode($request->data()['messages'][1]['content'], true);

            return $prompt['context']['participants'][0]['description'] === 'Experte en navigation'
                && $prompt['request']['party_details'] === 'Deux personnages débutants';
        });

        $proposal['details']['difficulty'] = 'Facile';
        $saved = $this->post(route('campaigns.quests.store', $campaign), $proposal);
        $quest = $campaign->quests()->sole();
        $url = route('campaigns.quests.show', [$campaign, $quest]);
        $saved->assertRedirect($url);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('sectionItem.name', 'La disparition')
            ->where('campaign.quests.0.details.difficulty', 'Facile')
            ->where('campaign.quests.0.details.objective', 'Interroger la gardienne')
            ->where('campaign.quests.0.details.start_place_id', $place->getKey())
            ->where('campaign.quests.0.details.private_notes', 'La gardienne a pris la cloche'));
        $this->actingAs($player)->get($url)->assertNotFound();

        $this->actingAs($gm)->put(route('campaigns.quests.save', [$campaign, $quest]), [
            ...$proposal,
            'status' => 'saved',
        ])->assertRedirect();
        $this->actingAs($player)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('campaign.quests.0.summary', 'Cherchez la cloche.')
            ->missing('campaign.quests.0.details'));
        Http::assertSentCount(1);
    }

    public function test_generation_checks_permissions_and_participant_scope_before_contacting_the_provider(): void
    {
        [$campaign, $gm, $player] = $this->campaign();
        [$other] = $this->campaign();
        $foreign = $other->characters()->create(['name' => 'Aventurier extérieur']);
        Http::fake();

        $placeUrl = route('campaigns.places.generate', $campaign);
        $questUrl = route('campaigns.quests.generate', $campaign);
        $this->postJson($placeUrl)->assertUnauthorized();
        $this->postJson($questUrl)->assertUnauthorized();
        $this->actingAs($player)->postJson($placeUrl)->assertForbidden();
        $this->postJson($questUrl)->assertForbidden();
        $this->actingAs($gm)->postJson(route('campaigns.quests.generate', $campaign), [
            'participant_ids' => [$foreign->getKey()],
        ])->assertUnprocessable()->assertJsonValidationErrors('participant_ids.0');
        Http::assertNothingSent();
    }

    public function test_invalid_provider_payloads_and_provider_failures_do_not_save_content(): void
    {
        [$campaign, $gm] = $this->campaign();
        [$other] = $this->campaign();
        $foreign = $other->places()->create(['name' => 'Lieu extérieur']);
        $endpoint = 'https://openrouter.ai/api/v1/chat/completions';
        Http::fake([$endpoint => Http::sequence()
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'JSON invalide']]]])
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'name' => 'Lieu proposé',
                'type' => 'building',
                'summary' => 'Un bâtiment abandonné',
                'description' => 'Une porte grince dans le vent.',
                'details' => ['neighbor_ids' => [$foreign->getKey()]],
            ])]]]])
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'name' => 'Lieu proposé',
                'type' => 'building',
                'summary' => 'Un bâtiment abandonné',
                'description' => 'Une porte grince dans le vent.',
                'details' => ['points_of_interest' => ['lantern' => ['name' => 'Lanterne']]],
            ])]]]])
            ->push(['choices' => [['finish_reason' => 'length', 'message' => ['content' => json_encode([
                'name' => 'Lieu tronqué',
                'type' => 'building',
                'summary' => 'Un bâtiment abandonné',
                'description' => 'Une porte grince dans le vent.',
            ])]]]])
            ->push(['choices' => []])
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => ' ']]]])
            ->push(['error' => ['code' => 401, 'message' => 'Détail confidentiel du fournisseur']], 401)
            ->push(['error' => ['code' => 402]], 402)
            ->push(['error' => ['code' => 403]], 403)
            ->push(['error' => ['code' => 404]], 404)
            ->push(['error' => ['code' => 429]], 429)
            ->push(['error' => ['code' => 503]], 503)
            ->push(['error' => ['code' => 408]])
            ->pushFailedConnection()]);

        $this->actingAs($gm);
        foreach ([
            [502, 'proposition IA reçue est invalide'],
            [502, 'proposition IA reçue est invalide'],
            [502, 'proposition IA reçue est invalide'],
            [502, 'proposition est incomplète'],
            [502, 'proposition est incomplète'],
            [502, 'proposition IA reçue est vide'],
            [502, 'OPENROUTER_API_KEY'],
            [503, 'plafond de dépenses'],
            [502, 'autorisations de la clé'],
            [502, 'OPENROUTER_MODEL'],
            [429, 'limite de requêtes'],
            [503, 'Aucun fournisseur OpenRouter'],
            [504, 'dans le délai prévu'],
            [504, 'dans le délai prévu'],
        ] as [$status, $message]) {
            $response = $this->postJson(route('campaigns.places.generate', $campaign))
                ->assertStatus($status)
                ->assertDontSee('Détail confidentiel du fournisseur');
            $this->assertStringContainsString($message, (string) $response->json('message'));
        }
        $this->assertSame(0, $campaign->places()->count());
    }

    /** @param array<string, mixed> $proposal */
    private function fakeProposal(array $proposal): void
    {
        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode($proposal, JSON_THROW_ON_ERROR)]]],
        ])]);
    }

    /** @return array{Campaign, User, User} */
    private function campaign(): array
    {
        $gm = User::factory()->create();
        $player = User::factory()->create();
        $campaign = Campaign::create([
            'created_by' => $gm->getKey(),
            'name' => 'La campagne des brumes',
            'game_type' => 'Vampire : la Mascarade',
            'settings' => ['house_rules' => 'Aucun jet de perception'],
        ]);
        $campaign->members()->attach($gm, ['role' => CampaignRole::GameMaster->value]);
        $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);

        return [$campaign, $gm, $player];
    }
}
