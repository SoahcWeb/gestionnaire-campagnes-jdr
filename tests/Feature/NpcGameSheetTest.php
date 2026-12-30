<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use App\Services\NpcGameSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NpcGameSheetTest extends TestCase
{
    use RefreshDatabase;

    public static function editions(): array
    {
        return [
            'D&D' => ['Dungeons & Dragons 5e', 'dnd5e', ['str' => 16, 'dex' => 14, 'wis' => 12, 'con' => 12, 'int' => 10, 'cha' => 10, 'ac' => 15, 'speed' => '9 m', 'cr' => '5', 'spell_ability' => 'wis', 'hp' => 8, 'hp_max' => 20], ['Mod. FOR' => 3, 'Mod. DEX' => 2, 'Mod. SAG' => 1, 'Bonus de maîtrise' => 3, 'Initiative' => 2, 'DD des sorts' => 12, 'JS FOR' => 3, 'JS DEX' => 5, 'JS SAG' => 1]],
            'Cthulhu 7' => ['L’Appel de Cthulhu', 'coc7', ['str' => 65, 'siz' => 65, 'con' => 50, 'pow' => 55, 'dex' => 65, 'app' => 50, 'int' => 55, 'edu' => 60, 'age' => 40], ['PV maximum' => 11, 'Santé mentale initiale' => 55, 'Points de magie maximum' => 11, 'Carrure' => 1, 'Bonus aux dégâts' => '+1D4', 'Mouvement' => 7]],
            'Cthulhu 6' => ['L’Appel de Cthulhu', 'coc6', ['str' => 13, 'siz' => 13, 'con' => 12, 'pow' => 11, 'dex' => 11, 'app' => 10, 'int' => 12, 'edu' => 13], ['PV maximum' => 13, 'Santé mentale initiale' => 55, 'Points de magie maximum' => 11, 'Bonus aux dégâts' => '+1D4']],
            'Vampire V5' => ['Vampire : la Mascarade', 'v5', ['strength' => 2, 'dexterity' => 2, 'stamina' => 3, 'charisma' => 3, 'manipulation' => 2, 'intelligence' => 3, 'wits' => 2, 'humanity' => 7, 'composure' => 2, 'resolve' => 4, 'hunger' => 2, 'blood_potency' => 1], ['Santé maximale' => 6, 'Volonté maximale' => 6]],
            'Vampire V20' => ['Vampire : la Mascarade', 'v20', ['strength' => 2, 'dexterity' => 2, 'stamina' => 3, 'charisma' => 3, 'manipulation' => 2, 'intelligence' => 3, 'wits' => 2, 'humanity' => 7, 'appearance' => 2, 'perception' => 3, 'health_max' => 7, 'willpower_max' => 5, 'blood_pool' => 7, 'blood_pool_max' => 10], []],
            'Star Wars Edge' => ['Star Wars', 'eote', ['brawn' => 3, 'soak_bonus' => 2, 'wounds' => 14, 'strain' => 12, 'agility' => 2, 'intellect' => 3, 'cunning' => 2, 'willpower' => 2, 'presence' => 2, 'melee_defense' => 0, 'ranged_defense' => 1], ['Encaissement' => 5]],
            'Star Wars Saga' => ['Star Wars', 'saga', ['str' => 16, 'dex' => 12, 'con' => 13, 'int' => 10, 'wis' => 11, 'cha' => 10, 'level' => 5, 'hp_max' => 35, 'reflex' => 17, 'fortitude' => 18, 'will' => 15, 'threshold' => 18], ['Mod. FOR' => 3]],
            'Star Wars D6' => ['Star Wars', 'd6', ['dexterity' => '3D+1', 'knowledge' => '2D', 'mechanical' => '2D', 'perception' => '3D', 'strength' => '2D+1', 'technical' => '2D', 'move' => 10], []],
        ];
    }

    #[DataProvider('editions')]
    public function test_an_ai_sheet_is_validated_calculated_and_saved_on_the_shared_npc(string $system, string $edition, array $values, array $derived): void
    {
        [$gm, $player] = User::factory()->count(2)->create()->all();
        $campaign = Campaign::create([
            'created_by' => $gm->id, 'name' => 'Chronique', 'game_type' => $system,
            'settings' => ['npc_ruleset' => $edition],
        ]);
        $campaign->members()->attach($gm, ['role' => CampaignRole::GameMaster->value]);
        $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);
        $place = $campaign->places()->create(['name' => 'Lieu témoin']);
        $quest = $campaign->quests()->create(['title' => 'Quête témoin', 'status' => 'saved']);
        $requestSheet = ['ruleset' => $edition, 'values' => $values, 'lists' => []];
        if ($edition === 'dnd5e') {
            $requestSheet['lists']['saves'] = [['name' => 'DEX', 'bonus' => 5]];
            $requestSheet['lists']['actions'] = [['name' => 'Épée', 'attack' => 6, 'damage' => '1d8+3', 'damage_type' => 'tranchant']];
        }
        if ($edition === 'coc7') {
            $requestSheet['lists']['skills'] = [['name' => 'Psychologie', 'percent' => 67]];
        }

        config(['services.openrouter.key' => 'fake', 'inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Http::fake(['*/chat/completions' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'npcs' => [['name' => 'PNJ du test', 'game_sheet' => $requestSheet, 'secrets' => 'Confidentiel']],
            ], JSON_THROW_ON_ERROR)]]],
        ])]);

        $placeArgs = [$campaign, 'places', $place];
        $questArgs = [$campaign, 'quests', $quest];
        $proposal = $this->actingAs($gm)->postJson(route('campaigns.npcs.generate', $placeArgs), [
            'count' => 1, 'role' => 'ally', 'detail' => 'standard', 'power' => 'formidable',
        ])->assertOk()->assertJsonPath('proposal.npcs.0.game_sheet.ruleset', $edition)->json('proposal.npcs.0');
        $this->assertDatabaseCount('characters', 0);
        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], $edition)
            && str_contains($request['messages'][1]['content'], 'formidable'));
        foreach ($derived as $label => $value) {
            $this->assertSame($value, $proposal['game_sheet']['derived'][$label]);
        }
        if ($edition === 'coc7') {
            $this->assertSame(['normal' => 67, 'hard' => 33, 'extreme' => 13], $proposal['game_sheet']['thresholds']['skills'][0]);
        }

        $this->post(route('campaigns.npcs.store', $placeArgs), ['npcs' => [[
            ...$proposal,
            'game_sheet' => $requestSheet,
        ]]])->assertRedirect()->assertSessionHasNoErrors();
        $npc = $campaign->characters()->sole();
        $this->assertEquals($requestSheet, $npc->game_sheet);
        $this->post(route('campaigns.npcs.attach', $questArgs), ['character_id' => $npc->id])->assertRedirect();

        $updateUrl = route('campaigns.npcs.game-sheet', [...$questArgs, $npc]);
        $this->put($updateUrl, ['game_sheet' => [...$requestSheet, 'values' => [...$values, 'forged' => 99]]])
            ->assertSessionHasErrorsIn('entryNpcs', 'values');
        $this->put($updateUrl, ['game_sheet' => [...$requestSheet, 'values' => []]])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route('campaigns.places.show', [$campaign, $place]))->assertInertia(fn (Assert $page) => $page
            ->where('entryNpcs.linked.0.game_sheet.ruleset', $edition)
            ->where('entryNpcs.linked.0.game_sheet.values', [])
            ->where('entryNpcs.linked.0.secrets', 'Confidentiel'));
        $this->actingAs($player)->putJson($updateUrl, ['game_sheet' => $requestSheet])->assertForbidden();
        $this->get(route('campaigns.quests.show', [$campaign, $quest]))->assertInertia(fn (Assert $page) => $page
            ->missing('entryNpcs.linked.0.game_sheet')
            ->missing('entryNpcs.linked.0.secrets'));
    }

    public function test_an_existing_star_wars_npc_can_get_stats_without_replacing_its_profile(): void
    {
        $gm = User::factory()->create();
        $campaign = Campaign::create(['created_by' => $gm->id, 'name' => 'Chronique', 'game_type' => 'Star Wars']);
        $campaign->members()->attach($gm, ['role' => CampaignRole::GameMaster->value]);
        $npc = $campaign->characters()->create([
            'name' => 'Sarel de test', 'profile' => ['profession' => 'Historienne'], 'secrets' => 'Secret original',
        ]);
        $place = $campaign->places()->create(['name' => 'Archives', 'details' => ['character_ids' => [$npc->id]]]);
        $args = [$campaign, 'places', $place, $npc];
        $gameSheet = ['ruleset' => 'eote', 'values' => ['intellect' => 3, 'brawn' => 2, 'agility' => 2, 'cunning' => 2, 'willpower' => 2, 'presence' => 3, 'wounds' => 12, 'strain' => 10, 'melee_defense' => 0, 'ranged_defense' => 0, 'soak_bonus' => 1]];
        config(['services.openrouter.key' => 'fake', 'inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Http::fake(['*/chat/completions' => Http::sequence()->push([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => '{"game_sheet":{"ruleset":"eote","values":{"intellect":3}}}']]],
        ])->push([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['game_sheet' => $gameSheet], JSON_THROW_ON_ERROR)]]],
        ])]);

        $this->actingAs($gm)->get(route('campaigns.places.show', [$campaign, $place]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('entryNpcs.linked.0.game_sheet', null)
                ->where('entryNpcs.linked.0.profile.profession', 'Historienne')
                ->where('entryNpcs.manage.ruleset', null)
                ->has('entryNpcs.manage.schemas.eote'));

        $url = route('campaigns.npcs.generate-sheet', $args);
        $this->actingAs($gm)->postJson($url, ['ruleset' => 'v5'])->assertUnprocessable();
        $this->postJson($url, ['ruleset' => 'eote'])->assertStatus(502)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'Vigueur'));
        $this->postJson($url, ['ruleset' => 'eote'])->assertOk()
            ->assertJsonPath('proposal.values.intellect', 3)
            ->assertJsonPath('proposal.derived.Encaissement', 3);
        $this->assertNull($npc->fresh()->game_sheet);
        $this->assertNull(NpcGameSheet::active($campaign));

        $this->put(route('campaigns.npcs.game-sheet', $args), ['game_sheet' => $gameSheet])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('campaigns.places.show', [$campaign, $place]))->assertInertia(fn (Assert $page) => $page
            ->where('entryNpcs.linked.0.name', $npc->name)
            ->where('entryNpcs.linked.0.profile.profession', 'Historienne')
            ->where('entryNpcs.linked.0.secrets', 'Secret original')
            ->where('entryNpcs.linked.0.game_sheet.values.intellect', 3));
    }

    public function test_a_legacy_vampire_can_receive_a_sheet_after_an_edition_is_chosen(): void
    {
        $gm = User::factory()->create();
        $campaign = Campaign::create(['created_by' => $gm->id, 'name' => 'Chronique gothique', 'game_type' => 'Vampire : la Mascarade']);
        $campaign->members()->attach($gm, ['role' => CampaignRole::GameMaster->value]);
        $npc = $campaign->characters()->create(['name' => 'Ancien PNJ']);
        $place = $campaign->places()->create(['name' => 'Le domaine', 'details' => ['character_ids' => [$npc->id]]]);

        $this->assertNull(NpcGameSheet::active($campaign));
        $this->actingAs($gm)->put(route('campaigns.update', $campaign), [
            'name' => $campaign->name, 'settings' => ['map_mode' => 'none', 'npc_ruleset' => 'v5'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->put(route('campaigns.npcs.game-sheet', [$campaign, 'places', $place, $npc]), [
            'game_sheet' => ['ruleset' => 'v5', 'values' => ['stamina' => 3]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('v5', $npc->fresh()->game_sheet['ruleset']);
        $this->assertSame([$npc->id], $place->fresh()->details['character_ids']);
    }

    public function test_a_place_renders_with_missing_partial_and_edge_of_the_empire_sheets(): void
    {
        $gm = User::factory()->create();
        $campaign = Campaign::create(['created_by' => $gm->id, 'name' => 'Dark Moon', 'game_type' => 'Star Wars']);
        $campaign->members()->attach($gm, ['role' => CampaignRole::GameMaster->value]);
        $place = $campaign->places()->create(['name' => 'Archives', 'summary' => 'Description publique']);
        $url = route('campaigns.places.show', [$campaign, $place]);

        $this->actingAs($gm)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('section', 'places')
            ->where('sectionItem.id', $place->id)
            ->has('entryNpcs.linked', 0));

        $legacy = $campaign->characters()->create(['name' => 'Ancien PNJ']);
        $partial = $campaign->characters()->create(['name' => 'Fiche partielle', 'game_sheet' => ['ruleset' => 'eote']]);
        $sarel = $campaign->characters()->create([
            'name' => 'Sarel témoin',
            'game_sheet' => ['ruleset' => 'eote', 'values' => ['brawn' => 3], 'lists' => [
                'skills' => [['name' => 'Sang-froid', 'rank' => 2]],
            ]],
        ]);
        $place->update(['details' => ['character_ids' => [$legacy->id, $partial->id, $sarel->id]]]);

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('campaign.places.0.summary', 'Description publique')
            ->has('entryNpcs.linked', 3)
            ->where('entryNpcs.linked.0.game_sheet', null)
            ->where('entryNpcs.linked.0.hasGameSheet', false)
            ->where('entryNpcs.linked.1.game_sheet.values', [])
            ->where('entryNpcs.linked.1.game_sheet.lists', [])
            ->where('entryNpcs.linked.2.game_sheet.lists.skills.0.rank', 2)
            ->where('entryNpcs.linked.2.game_sheet.thresholds', null));
    }
}
