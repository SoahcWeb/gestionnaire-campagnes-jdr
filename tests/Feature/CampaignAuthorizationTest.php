<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CampaignAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_creator_is_assigned_the_game_master_role(): void
    {
        $creator = User::factory()->create();

        $response = $this->actingAs($creator)->post(route('campaigns.store'), [
            'name' => 'La campagne',
            'description' => 'Une aventure.',
        ]);

        $campaign = Campaign::query()->where('name', 'La campagne')->firstOrFail();
        $response->assertRedirect(route('campaigns.show', $campaign));

        $this->assertSame($creator->getKey(), $campaign->created_by);
        $this->assertDatabaseHas('campaign_user', [
            'campaign_id' => $campaign->getKey(),
            'user_id' => $creator->getKey(),
            'role' => CampaignRole::GameMaster->value,
        ]);
    }

    public function test_only_game_masters_can_edit_campaign_content(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->actingAs($player)
            ->put(route('campaigns.update', $campaign), [
                'name' => 'Modification refusée',
                'description' => null,
            ])
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->put(route('campaigns.update', $campaign), [
                'name' => 'Nouveau nom',
                'description' => null,
                'context' => 'Contexte modifié',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('campaigns', [
            'id' => $campaign->getKey(),
            'name' => 'Nouveau nom',
            'context' => 'Contexte modifié',
        ]);
    }

    public function test_only_game_masters_can_invite_and_remove_players(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        $newPlayer = User::factory()->create();

        $this->actingAs($player)
            ->post(route('campaigns.members.store', $campaign), ['email' => $newPlayer->email])
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->post(route('campaigns.members.store', $campaign), ['email' => $newPlayer->email])
            ->assertRedirect();

        $this->assertDatabaseHas('campaign_user', [
            'campaign_id' => $campaign->getKey(),
            'user_id' => $newPlayer->getKey(),
            'role' => CampaignRole::Player->value,
        ]);

        $this->actingAs($gameMaster)
            ->delete(route('campaigns.members.destroy', [$campaign, $gameMaster]))
            ->assertForbidden();

        $this->actingAs($player)
            ->delete(route('campaigns.members.destroy', [$campaign, $newPlayer]))
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->delete(route('campaigns.members.destroy', [$campaign, $newPlayer]))
            ->assertRedirect();

        $this->assertDatabaseMissing('campaign_user', [
            'campaign_id' => $campaign->getKey(),
            'user_id' => $newPlayer->getKey(),
        ]);
    }

    public function test_quest_generation_is_authorized_only_for_game_masters(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->assertTrue(Gate::forUser($gameMaster)->allows('generateQuest', $campaign));
        $this->assertFalse(Gate::forUser($player)->allows('generateQuest', $campaign));
    }

    public function test_quest_generation_route_checks_the_policy_before_reporting_it_is_unavailable(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->actingAs($player)
            ->post(route('campaigns.quests.generate', $campaign))
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->post(route('campaigns.quests.generate', $campaign))
            ->assertStatus(501);
    }

    public function test_dashboard_lists_campaigns_and_the_current_users_role(): void
    {
        [$campaign, $gameMaster] = $this->campaignWithMembers();

        $this->actingAs($gameMaster)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('campaigns', 1)
                ->where('campaigns.0.id', $campaign->getKey())
                ->where('campaigns.0.role', CampaignRole::GameMaster->value)
                ->where('auth.user.id', $gameMaster->getKey())
                ->where('auth.capabilities.create_campaign', true));
    }

    public function test_dashboard_only_lists_campaigns_the_user_belongs_to(): void
    {
        [$campaign] = $this->campaignWithMembers();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('campaigns', 0));
    }

    public function test_a_user_can_be_a_game_master_in_one_campaign_and_a_player_in_another(): void
    {
        $user = User::factory()->create();
        $otherGameMaster = User::factory()->create();

        $gameMasterCampaign = Campaign::create([
            'created_by' => $user->getKey(),
            'name' => 'Campagne dirigée',
        ]);
        $gameMasterCampaign->members()->attach($user, ['role' => CampaignRole::GameMaster->value]);

        $playerCampaign = Campaign::create([
            'created_by' => $otherGameMaster->getKey(),
            'name' => 'Campagne rejointe',
        ]);
        $playerCampaign->members()->attach($otherGameMaster, ['role' => CampaignRole::GameMaster->value]);
        $playerCampaign->members()->attach($user, ['role' => CampaignRole::Player->value]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('campaigns', 2)
                ->where('campaigns.0.role', CampaignRole::GameMaster->value)
                ->where('campaigns.1.role', CampaignRole::Player->value));

        $this->get(route('campaigns.show', $playerCampaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.edit', false)
                ->where('permissions.invite', false)
                ->where('permissions.generate_quest', false));

        $this->get(route('campaigns.show', $gameMasterCampaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.edit', true)
                ->where('permissions.invite', true)
                ->where('permissions.generate_quest', true));
    }

    public function test_campaign_page_shows_members_and_role_permissions(): void
    {
        [$campaign, , $player] = $this->campaignWithMembers();

        $this->actingAs($player)
            ->get(route('campaigns.show', $campaign))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Campaigns/Show')
                ->has('campaign.members', 2)
                ->where('permissions.edit', false)
                ->where('permissions.invite', false)
                ->where('permissions.generate_quest', false));
    }

    public function test_non_members_cannot_view_campaign_page(): void
    {
        [$campaign] = $this->campaignWithMembers();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('campaigns.show', $campaign))
            ->assertForbidden();
    }

    public function test_only_the_campaign_game_master_receives_private_note_content(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->actingAs($gameMaster)->post(route('campaigns.notes.store', $campaign), [
            'public_text' => 'Résumé public',
            'private_text' => 'Secret réservé au maître de jeu',
        ])->assertRedirect();
        $campaign->notes()->create(['private_text' => 'Entrée entièrement privée']);
        $note = $campaign->notes()->whereNotNull('public_text')->firstOrFail();

        $this->get(route('campaigns.show', $campaign))->assertInertia(fn (Assert $page) => $page
            ->where('campaign.notes.1.private_text', 'Secret réservé au maître de jeu'));

        $this->actingAs($player)->get(route('campaigns.show', $campaign))
            ->assertDontSee('Secret réservé au maître de jeu')
            ->assertDontSee('Entrée entièrement privée')
            ->assertInertia(fn (Assert $page) => $page
                ->has('campaign.notes', 1)
                ->where('campaign.notes.0.public_text', 'Résumé public')
                ->missing('campaign.notes.0.private_text')
                ->missing('campaign.notes.0.update_url'));

        $this->put(route('campaigns.notes.update', [$campaign, $note]), [
            'public_text' => 'Modification interdite',
        ])->assertForbidden();
    }

    public function test_campaign_content_writes_require_the_campaign_game_master_and_scope_nested_ids(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        [$otherCampaign] = $this->campaignWithMembers();
        $otherNote = $otherCampaign->notes()->create(['private_text' => 'Autre campagne']);
        $otherQuest = $otherCampaign->quests()->create(['title' => 'Autre quête', 'status' => 'proposed']);

        $this->actingAs($player)
            ->post(route('campaigns.places.store', $campaign), ['name' => 'Lieu interdit'])->assertForbidden();
        $this->post(route('campaigns.quests.store', $campaign), ['title' => 'Quête interdite'])->assertForbidden();
        $this->post(route('campaigns.notes.store', $campaign), ['public_text' => 'Note interdite'])->assertForbidden();

        $this->actingAs($gameMaster)
            ->post(route('campaigns.places.store', $campaign), ['name' => 'Un lieu'])->assertRedirect();
        $this->post(route('campaigns.quests.store', $campaign), ['title' => 'Une quête'])->assertRedirect();
        $this->put(route('campaigns.notes.update', [$campaign, $otherNote]), ['public_text' => 'Intrusion'])->assertNotFound();
        $this->put(route('campaigns.quests.save', [$campaign, $otherQuest]), ['title' => 'Intrusion'])->assertNotFound();

        $this->assertDatabaseHas('campaign_places', ['campaign_id' => $campaign->id, 'name' => 'Un lieu']);
        $this->assertDatabaseHas('quests', ['campaign_id' => $campaign->id, 'title' => 'Une quête', 'status' => 'saved']);
    }

    public function test_missing_campaigns_return_not_found(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('campaigns.show', 999999))
            ->assertNotFound();
    }

    public function test_regular_account_cannot_open_an_admin_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertNotFound();
    }

    public function test_campaign_pages_and_actions_require_authentication(): void
    {
        [$campaign, , $player] = $this->campaignWithMembers();

        $this->get(route('campaigns.show', $campaign))
            ->assertRedirect(route('login'));

        $this->post(route('campaigns.store'), ['name' => 'Invité', 'description' => null])
            ->assertRedirect(route('login'));

        $this->put(route('campaigns.update', $campaign), ['name' => 'Invité', 'description' => null])
            ->assertRedirect(route('login'));

        $this->post(route('campaigns.members.store', $campaign), ['email' => $player->email])
            ->assertRedirect(route('login'));

        $this->delete(route('campaigns.members.destroy', [$campaign, $player]))
            ->assertRedirect(route('login'));

        $this->post(route('campaigns.quests.generate', $campaign))
            ->assertRedirect(route('login'));
    }

    /**
     * @return array{Campaign, User, User}
     */
    private function campaignWithMembers(): array
    {
        $gameMaster = User::factory()->create();
        $player = User::factory()->create();
        $campaign = Campaign::create([
            'created_by' => $gameMaster->getKey(),
            'name' => 'Campagne de test',
        ]);

        $campaign->members()->attach($gameMaster, ['role' => CampaignRole::GameMaster->value]);
        $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);

        return [$campaign, $gameMaster, $player];
    }
}
