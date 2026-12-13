<?php

namespace Tests\Feature;

use App\Ai\Agents\QuestDraftAgent;
use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\Quest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Exceptions\AiException;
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
        $this->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('section', 'overview')
                ->has('navigationCampaigns', 1)
                ->where('navigationCampaigns.0.id', $campaign->getKey())
                ->where('navigationCampaigns.0.name', $campaign->name));

        $this->assertSame($creator->getKey(), $campaign->created_by);
        $this->assertSame('active', $campaign->status);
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
                'game_type' => null,
                'status' => 'active',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('campaigns', [
            'id' => $campaign->getKey(),
            'name' => 'Nouveau nom',
            'context' => 'Contexte modifié',
        ]);
    }

    public function test_only_game_masters_can_delete_a_campaign(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        $deleteUrl = route('campaigns.destroy', $campaign, false);

        $this->actingAs($player)->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page->where('contentActions.deleteCampaign', null));
        $this->delete($deleteUrl)->assertForbidden();
        $this->assertModelExists($campaign);

        $this->actingAs($gameMaster)->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page->where('contentActions.deleteCampaign', $deleteUrl));
        $this->delete($deleteUrl)->assertRedirect(route('campaigns.index'));
        $this->assertModelMissing($campaign);
        $this->assertDatabaseMissing('campaign_user', ['campaign_id' => $campaign->getKey()]);
    }

    public function test_creation_offers_and_saves_the_three_game_systems(): void
    {
        $this->actingAs(User::factory()->create());
        $systems = [
            'Dungeons & Dragons 5e' => 'dnd',
            'L’Appel de Cthulhu' => 'cthulhu',
            'Vampire : la Mascarade' => 'vampire',
        ];

        $this->get(route('campaigns.index'))
            ->assertInertia(fn (Assert $page) => $page->where('gameTypes', array_keys($systems)));

        foreach ($systems as $system => $theme) {
            $response = $this->post(route('campaigns.store'), ['name' => $system, 'game_type' => $system]);
            $campaign = Campaign::query()->where('name', $system)->firstOrFail();
            $response->assertRedirect(route('campaigns.show', $campaign));
            $this->assertSame($system, $campaign->game_type);

            foreach (['campaigns.show', 'campaigns.places.index'] as $route) {
                $this->get(route($route, $campaign))
                    ->assertInertia(fn (Assert $page) => $page
                        ->where('campaign.game_type', $system)
                        ->where('theme', $theme));
            }
        }

        $customType = $this->post(route('campaigns.store'), [
            'name' => 'Système personnalisé',
            'game_type' => 'Fantasy',
        ]);
        $campaign = Campaign::query()->where('name', 'Système personnalisé')->firstOrFail();
        $customType->assertRedirect(route('campaigns.show', $campaign));
        $this->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'classic'));
    }

    public function test_existing_game_systems_keep_their_value_and_use_the_mapped_theme(): void
    {
        [$campaign, , $player] = $this->campaignWithMembers();

        foreach ([['AD&D', 'dnd'], [null, 'classic'], ['inconnu', 'classic']] as [$system, $theme]) {
            $campaign->update(['game_type' => $system]);

            foreach (['campaigns.show', 'campaigns.members.index', 'campaigns.places.index', 'campaigns.quests.index', 'campaigns.notes.index'] as $route) {
                $this->actingAs($player)->get(route($route, $campaign))
                    ->assertInertia(fn (Assert $page) => $page
                        ->where('campaign.game_type', $system)
                        ->where('theme', $theme));
            }
        }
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
        $this->get(route('campaigns.members.index', $campaign))
            ->assertInertia(fn (Assert $page) => $page->has('campaign.members', 2));
        $this->assertDatabaseHas('campaign_user', [
            'campaign_id' => $campaign->getKey(),
            'user_id' => $gameMaster->getKey(),
            'role' => CampaignRole::GameMaster->value,
        ]);
    }

    public function test_quest_generation_is_authorized_only_for_game_masters(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->assertTrue(Gate::forUser($gameMaster)->allows('generateQuest', $campaign));
        $this->assertFalse(Gate::forUser($player)->allows('generateQuest', $campaign));
    }

    public function test_quest_generation_is_disabled_until_budget_approval(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->actingAs($player)
            ->postJson(route('campaigns.quests.generate', $campaign), [
                'objective' => 'Trouver la relique',
                'context' => 'Une tour abandonnée',
            ])
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->postJson(route('campaigns.quests.generate', $campaign), [
                'objective' => 'Trouver la relique',
                'context' => 'Une tour abandonnée',
            ])
            ->assertStatus(503)
            ->assertJsonPath('message', 'La génération de quête par IA est désactivée en attente de validation du budget.');

        $this->assertDatabaseCount('quests', 0);
    }

    public function test_approved_ai_generation_returns_a_valid_unsaved_draft(): void
    {
        [$campaign, $gameMaster] = $this->campaignWithMembers();
        config()->set('services.quest_ai.enabled', true);
        config()->set('ai.providers.openrouter.key', 'test-key');
        $this->assertSame('openai/gpt-6-luna', config('services.quest_ai.model'));

        QuestDraftAgent::fake([[
            'title' => 'La relique oubliée',
            'summary' => 'Explorez la tour et retrouvez la relique.',
        ]]);

        $this->actingAs($gameMaster)
            ->postJson(route('campaigns.quests.generate', $campaign), [
                'objective' => 'Trouver la relique',
                'context' => 'Une tour abandonnée',
            ])
            ->assertOk()
            ->assertJson([
                'draft' => [
                    'title' => 'La relique oubliée',
                    'summary' => 'Explorez la tour et retrouvez la relique.',
                    'status' => 'proposed',
                ],
            ]);

        $this->assertDatabaseCount('quests', 0);
    }

    public function test_provider_failures_are_reported_without_exposing_provider_details(): void
    {
        [$campaign, $gameMaster] = $this->campaignWithMembers();
        config()->set('services.quest_ai.enabled', true);
        config()->set('ai.providers.openrouter.key', 'test-key');

        QuestDraftAgent::fake([
            fn () => throw new AiException('provider-secret'),
        ]);

        $this->actingAs($gameMaster)
            ->postJson(route('campaigns.quests.generate', $campaign), [
                'objective' => 'Trouver la relique',
            ])
            ->assertStatus(502)
            ->assertJsonPath(
                'message',
                'Le fournisseur IA n’a pas pu générer le brouillon. Réessayez plus tard.',
            )
            ->assertDontSee('provider-secret');
    }

    public function test_invalid_provider_output_is_rejected(): void
    {
        [$campaign, $gameMaster] = $this->campaignWithMembers();
        config()->set('services.quest_ai.enabled', true);
        config()->set('ai.providers.openrouter.key', 'test-key');

        QuestDraftAgent::fake([[
            'title' => str_repeat('t', 256),
            'summary' => 'Résumé',
        ]]);

        $this->actingAs($gameMaster)
            ->postJson(route('campaigns.quests.generate', $campaign), [
                'objective' => 'Trouver la relique',
            ])
            ->assertStatus(502)
            ->assertJsonPath(
                'message',
                'Le fournisseur IA a retourné un brouillon invalide. Réessayez plus tard.',
            );

        $this->assertDatabaseCount('quests', 0);
    }

    public function test_campaign_type_and_status_are_validated_and_exposed(): void
    {
        $creator = User::factory()->create();

        $this->actingAs($creator)
            ->post(route('campaigns.store'), [
                'name' => 'Campagne',
                'game_type' => str_repeat('x', 81),
                'status' => 'deleted',
            ])
            ->assertSessionHasErrors(['game_type', 'status']);

        $this->actingAs($creator)
            ->post(route('campaigns.store'), [
                'name' => 'Campagne avec type',
                'game_type' => 'Fantasy',
                'status' => 'active',
            ])
            ->assertRedirect(route('campaigns.show', Campaign::query()->where('name', 'Campagne avec type')->firstOrFail()));

        $campaign = Campaign::query()->where('name', 'Campagne avec type')->firstOrFail();

        $this->actingAs($creator)
            ->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('campaign.game_type', 'Fantasy')
                ->where('campaign.status', 'active'));
    }

    public function test_only_game_masters_can_save_and_modify_quests(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->actingAs($player)
            ->post(route('campaigns.quests.store', $campaign), [
                'title' => 'Quête refusée',
                'summary' => 'Résumé',
            ])
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->post(route('campaigns.quests.store', $campaign), [
                'title' => 'Quête enregistrée',
                'summary' => 'Résumé enregistré',
                'status' => 'saved',
            ])
            ->assertRedirect();

        $quest = Quest::query()->where('campaign_id', $campaign->getKey())->firstOrFail();
        $this->assertSame('saved', $quest->status);

        $this->actingAs($player)
            ->put(route('campaigns.quests.update', [$campaign, $quest]), [
                'title' => 'Modification refusée',
                'summary' => 'Résumé refusé',
            ])
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->put(route('campaigns.quests.update', [$campaign, $quest]), [
                'title' => 'Quête modifiée',
                'summary' => 'Résumé modifié',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('quests', [
            'id' => $quest->getKey(),
            'campaign_id' => $campaign->getKey(),
            'title' => 'Quête modifiée',
            'summary' => 'Résumé modifié',
            'status' => 'saved',
        ]);
    }

    public function test_saved_quests_are_readable_by_members_but_drafts_only_by_game_masters(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $saved = $campaign->quests()->create([
            'title' => 'Quête enregistrée',
            'status' => 'saved',
        ]);
        $draft = $campaign->quests()->create([
            'title' => 'Brouillon',
            'status' => 'proposed',
        ]);

        $this->actingAs($player)
            ->getJson(route('campaigns.quests.show', [$campaign, $saved]))
            ->assertOk();

        $this->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->has('campaign.quests', 1)
                ->where('campaign.quests.0.title', 'Quête enregistrée'));

        $this->withSession([
            'questDraft' => [
                'title' => 'Brouillon privé',
                'summary' => 'Résumé privé',
                'status' => 'proposed',
            ],
        ])
            ->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('campaign.questDraft', null));

        $this->actingAs($player)
            ->getJson(route('campaigns.quests.show', [$campaign, $draft]))
            ->assertForbidden();

        $this->actingAs($gameMaster)
            ->getJson(route('campaigns.quests.show', [$campaign, $draft]))
            ->assertOk();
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
        $this->campaignWithMembers();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('campaigns', 0)
                ->has('navigationCampaigns', 0));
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
                ->has('navigationCampaigns', 2)
                ->where('navigationCampaigns.0.id', $gameMasterCampaign->getKey())
                ->where('navigationCampaigns.1.id', $playerCampaign->getKey())
                ->where('campaigns.0.role', CampaignRole::GameMaster->value)
                ->where('campaigns.1.role', CampaignRole::Player->value));

        $this->get(route('campaigns.show', $playerCampaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.edit', false)
                ->where('permissions.invite', false)
                ->where('permissions.generate_quest', false)
                ->where('permissions.quest_generation_enabled', false));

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

    public function test_campaign_submenu_pages_use_the_campaign_policy_and_select_their_section(): void
    {
        [$campaign, , $player] = $this->campaignWithMembers();
        [$otherCampaign] = $this->campaignWithMembers();

        foreach (['members', 'places', 'quests', 'notes'] as $section) {
            $route = 'campaigns.'.$section.'.index';

            $this->actingAs($player)->get(route($route, $campaign))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Campaigns/Show')
                    ->where('section', $section)
                    ->where('campaign.id', $campaign->getKey())
                    ->has('navigationCampaigns', 1)
                    ->where('navigationCampaigns.0.id', $campaign->getKey()));

            $this->get(route($route, $otherCampaign))->assertForbidden();
        }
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

        $this->get(route('campaigns.notes.index', $campaign))
            ->assertDontSee('Secret réservé au maître de jeu')
            ->assertDontSee('Entrée entièrement privée')
            ->assertInertia(fn (Assert $page) => $page
                ->where('section', 'notes')
                ->has('campaign.notes', 1)
                ->where('campaign.notes.0.public_text', 'Résumé public')
                ->missing('campaign.notes.0.private_text'));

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
        $quest = $campaign->quests()->where('title', 'Une quête')->firstOrFail();
        $this->assertSame('proposed', $quest->status);

        $saveUrl = route('campaigns.quests.save', [$campaign, $quest]);
        $this->actingAs($player)
            ->put($saveUrl, ['title' => 'Publication interdite'])
            ->assertForbidden();

        $this->actingAs($gameMaster)->put($saveUrl, [
            'title' => 'Une quête révisée',
            'status' => 'proposed',
        ])->assertRedirect();
        $this->assertDatabaseHas('quests', [
            'id' => $quest->id,
            'campaign_id' => $campaign->id,
            'title' => 'Une quête révisée',
            'status' => 'proposed',
        ]);

        $this->put($saveUrl, ['title' => 'Une quête publiée'])->assertRedirect();
        $this->assertDatabaseHas('quests', [
            'id' => $quest->id,
            'campaign_id' => $campaign->id,
            'title' => 'Une quête publiée',
            'status' => 'saved',
        ]);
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
