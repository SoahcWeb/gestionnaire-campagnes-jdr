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

class CampaignNpcTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openrouter.key' => 'fake', 'inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
    }

    public function test_npcs_are_proposed_in_a_batch_saved_after_review_and_reused_on_a_quest(): void
    {
        [$campaign, $gm, $player] = $this->campaign();
        $place = $campaign->places()->create([
            'name' => 'Château royal',
            'description' => 'Une herse se lève.',
            'details' => ['ambience' => 'Solennelle'],
            'private_details' => ['dangers' => 'Le donjon est piégé.'],
        ]);
        $quest = $campaign->quests()->create([
            'title' => 'Le sceau perdu',
            'status' => 'saved',
            'details' => ['objective' => 'Retrouver le sceau.', 'place_ids' => [$place->id]],
        ]);
        $placeRoute = [$campaign, 'places', $place];
        $questRoute = [$campaign, 'quests', $quest];

        Http::fake(['*/chat/completions' => Http::response([
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => ['content' => json_encode(['npcs' => [
                    ['name' => 'Aline de Brume', 'description' => 'Une cape rouge.', 'profile' => ['role' => 'Alliée', 'profession' => 'Bibliothécaire'], 'secrets' => 'Connaît le passage.'],
                    ['name' => 'Basile du Guet', 'profile' => ['role' => 'Garde']],
                ]], JSON_THROW_ON_ERROR)],
            ]],
        ])]);

        $this->actingAs($gm)->postJson(route('campaigns.npcs.generate', $placeRoute), [
            'count' => 6, 'role' => 'ally', 'detail' => 'detailed',
        ])->assertUnprocessable();
        Http::assertNothingSent();

        $response = $this->postJson(route('campaigns.npcs.generate', $placeRoute), [
            'count' => 2, 'role' => 'ally', 'detail' => 'detailed',
        ])->assertOk()->assertJsonCount(2, 'proposal.npcs');
        $proposal = $response->json('proposal.npcs');
        $this->assertDatabaseCount('characters', 0);
        Http::assertSent(function (Request $request): bool {
            $input = json_decode($request['messages'][1]['content'], true, flags: JSON_THROW_ON_ERROR);

            return $input['request']['count'] === 2
                && $input['context']['entry']['description'] === 'Une herse se lève.'
                && ! str_contains($request['messages'][1]['content'], 'Le donjon est piégé.');
        });

        $proposal[0]['profile']['motivations'] = 'Protéger les archives.';
        $this->post(route('campaigns.npcs.store', $placeRoute), ['npcs' => [$proposal[0]], 'ai_proof' => $response->json('ai_proof')])->assertRedirect();
        $this->post(route('campaigns.npcs.store', $placeRoute), ['npcs' => [$proposal[0]]])->assertRedirect();
        $npc = $campaign->characters()->sole();
        $this->assertTrue($npc->ai_generated);
        $this->assertSame([$npc->id], $place->fresh()->details['character_ids']);
        $this->assertSame('Solennelle', $place->fresh()->details['ambience']);

        $this->post(route('campaigns.npcs.attach', $questRoute), ['character_id' => $npc->id])->assertRedirect();
        $this->assertSame([$npc->id], $quest->fresh()->details['character_ids']);
        $this->postJson(route('campaigns.npcs.generate', $questRoute), [
            'count' => 2, 'role' => 'witness', 'detail' => 'standard',
        ])->assertStatus(502);
        Http::assertSent(function (Request $request): bool {
            $input = json_decode($request['messages'][1]['content'], true, flags: JSON_THROW_ON_ERROR);

            return ($input['context']['entry']['title'] ?? null) === 'Le sceau perdu'
                && ($input['context']['linked_places'][0]['name'] ?? null) === 'Château royal'
                && ($input['context']['linked_characters'][0]['name'] ?? null) === 'Aline de Brume';
        });

        $this->get(route('campaigns.places.show', [$campaign, $place]))->assertInertia(fn (Assert $page) => $page
            ->where('entryNpcs.linked.0.profile.motivations', 'Protéger les archives.')
            ->where('entryNpcs.linked.0.secrets', 'Connaît le passage.')
            ->where('entryNpcs.manage.max', 5));

        $this->actingAs($player)->get(route('campaigns.quests.show', [$campaign, $quest]))->assertInertia(fn (Assert $page) => $page
            ->where('entryNpcs.linked.0.name', $npc->name)
            ->where('entryNpcs.linked.0.description', 'Une cape rouge.')
            ->missing('entryNpcs.linked.0.secrets')
            ->missing('entryNpcs.linked.0.detachUrl')
            ->where('entryNpcs.manage', null)
            ->missing('campaign.quests.0.details'));
        $this->postJson(route('campaigns.npcs.generate', $placeRoute), [])->assertForbidden();
        $this->postJson(route('campaigns.npcs.store', $placeRoute), ['npcs' => [$proposal[0]]])->assertForbidden();
        $this->postJson(route('campaigns.npcs.attach', $questRoute), ['character_id' => $npc->id])->assertForbidden();
        $this->deleteJson(route('campaigns.npcs.detach', [...$questRoute, $npc]))->assertForbidden();

        $this->actingAs($gm)->delete(route('campaigns.npcs.detach', [...$placeRoute, $npc]))->assertRedirect();
        $this->assertSame([], $place->fresh()->details['character_ids']);
        $this->assertSame([$npc->id], $quest->fresh()->details['character_ids']);
        $this->assertDatabaseCount('characters', 1);
    }

    public function test_foreign_entries_and_characters_cannot_be_used(): void
    {
        [$campaign, $gm] = $this->campaign();
        [$foreign] = $this->campaign();
        $own = $campaign->places()->create(['name' => 'Le port']);
        $foreignPlace = $foreign->places()->create(['name' => 'La cour']);
        $foreignNpc = $foreign->characters()->create(['name' => 'Invité']);

        $this->actingAs($gm)->postJson(route('campaigns.npcs.generate', [$campaign, 'places', $foreignPlace]), [
            'count' => 1, 'role' => 'ally', 'detail' => 'standard',
        ])->assertNotFound();
        $this->postJson(route('campaigns.npcs.attach', [$campaign, 'places', $own]), [
            'character_id' => $foreignNpc->id,
        ])->assertUnprocessable();
        $this->deleteJson(route('campaigns.npcs.detach', [$campaign, 'places', $own, $foreignNpc]))->assertNotFound();
        Http::assertNothingSent();
        $this->assertNull($own->fresh()->details);
    }

    /** @return array{Campaign, User, User} */
    private function campaign(): array
    {
        [$gm, $player] = User::factory()->count(2)->create()->all();
        $campaign = Campaign::create(['created_by' => $gm->id, 'name' => 'Chronique royale', 'game_type' => 'Vampire : la Mascarade']);
        $campaign->members()->attach($gm, ['role' => CampaignRole::GameMaster->value]);
        $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);

        return [$campaign, $gm, $player];
    }
}
