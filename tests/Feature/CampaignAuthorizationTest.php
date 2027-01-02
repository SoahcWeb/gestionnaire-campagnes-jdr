<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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
        $this->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('section', 'overview')
                ->has('navigationCampaigns', 1)
                ->where('navigationCampaigns.0.id', $campaign->getKey())
                ->where('navigationCampaigns.0.name', $campaign->name));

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

    public function test_creation_offers_and_saves_the_supported_game_systems(): void
    {
        $this->actingAs(User::factory()->create());
        $systems = [
            'Dungeons & Dragons 5e' => 'dnd',
            'L’Appel de Cthulhu' => 'cthulhu',
            'Vampire : la Mascarade' => 'vampire',
            'Star Wars' => 'starwars',
            'AD&D' => 'dnd',
        ];

        $this->get(route('campaigns.index'))
            ->assertInertia(fn (Assert $page) => $page->where('gameTypes', array_keys($systems)));

        foreach ($systems as $system => $theme) {
            $response = $this->post(route('campaigns.store'), ['name' => $system, 'game_type' => $system]);
            $campaign = Campaign::query()->where('name', $system)->firstOrFail();
            $response->assertRedirect(route('campaigns.show', $campaign));
            $this->assertSame($system, $campaign->game_type);

            foreach (['campaigns.show', 'campaigns.places.index', 'campaigns.quests.index', 'campaigns.members.index', 'campaigns.notes.index'] as $route) {
                $this->get(route($route, $campaign))
                    ->assertInertia(fn (Assert $page) => $page
                        ->where('campaign.game_type', $system)
                        ->where('theme', $theme));
            }
        }

        $this->get(route('campaigns.index'))->assertInertia(fn (Assert $page) => $page
            ->where('campaigns.3.name', 'Star Wars')
            ->where('campaigns.3.theme', 'starwars'));

        $this->post(route('campaigns.store'), ['name' => 'Système inconnu', 'game_type' => 'inconnu'])
            ->assertSessionHasErrors('game_type');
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
            'pending' => true,
        ]);

        $this->actingAs($newPlayer)
            ->post(route('my-games.invitations.accept', $campaign))
            ->assertRedirect(route('my-games'));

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

    public function test_quest_generation_route_checks_the_policy_before_reporting_it_is_unavailable(): void
    {
        config(['services.openrouter.key' => null]);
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

    public function test_quest_images_are_preserved_on_edit_and_drafts_remain_private(): void
    {
        Storage::fake('local');
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();

        $this->actingAs($gameMaster)->post(route('campaigns.quests.store', $campaign), [
            'title' => 'Une quête illustrée',
            'details' => ['private_notes' => 'Secret de quête'],
            'image_settings' => ['mode' => 'upload'],
            'image_file' => $this->questImage(),
        ])->assertRedirect();
        $quest = $campaign->quests()->sole();
        $path = $quest->image_path ?? throw new \RuntimeException('Image de quête absente.');
        $imageUrl = route('campaigns.quests.image', [$campaign, $quest]);
        $saveUrl = route('campaigns.quests.save', [$campaign, $quest]);
        Storage::disk('local')->assertExists($path);

        $this->get($imageUrl)->assertOk();
        $this->actingAs($player)->get($imageUrl)->assertForbidden();
        $this->actingAs($gameMaster)->post($saveUrl, [
            '_method' => 'PUT',
            'title' => 'Quête révisée',
            'status' => 'proposed',
            'image_settings' => ['mode' => 'upload'],
        ])->assertRedirect();
        $this->assertSame($path, $quest->refresh()->image_path);
        $this->put($saveUrl, ['title' => 'Quête publiée', 'status' => 'saved'])->assertRedirect();

        $campaign->update(['game_type' => 'Star Wars']);
        $this->actingAs($player)->get($imageUrl)->assertOk();
        $this->get(route('campaigns.quests.index', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('campaign.quests.0.title', 'Quête publiée')
                ->where('campaign.quests.0.image_url', route('campaigns.quests.image', [
                    'campaign' => $campaign,
                    'quest' => $quest,
                    'v' => sha1($path),
                ], false))
                ->missing('campaign.quests.0.image_path')
                ->missing('campaign.quests.0.image_settings')
                ->missing('campaign.quests.0.details'));
    }

    public function test_place_generation_pricing_uses_the_configured_models_and_token_estimate(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        config([
            'services.openrouter.key' => 'test-key',
            'services.openrouter.model' => 'deepseek/deepseek-v4.1-flash-1017',
            'services.openrouter.image_model' => 'black-forest-labs/flux-3-1-image',
            'services.openrouter.image_quality' => 'low',
            'services.openrouter.image_resolution' => '1K',
            'place-generation.example_tokens.cached_input' => 1000,
            'place-generation.credits_per_usd' => null,
        ]);

        $url = route('campaigns.places.index', $campaign);
        $this->actingAs($gameMaster)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('placeGenerationPricing.manualCredits', 0)
            ->where('placeGenerationPricing.creditsPerUsd', null)
            ->where('placeGenerationPricing.text.model', 'DeepSeek V4.1 Flash 1017')
            ->where('placeGenerationPricing.text.tokens.cachedInput', 1000)
            ->where('placeGenerationPricing.text.usd', fn ($value) => abs($value - 0.0006211) < 0.00000001)
            ->where('placeGenerationPricing.text.credits', null)
            ->where('placeGenerationPricing.image.model', 'FLUX 3.1 Image')
            ->where('placeGenerationPricing.image.usd', 0.01125)
            ->where('placeGenerationPricing.image.credits', null));

        config(['place-generation.credits_per_usd' => 10000]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('placeGenerationPricing.text.credits', 7)
            ->where('placeGenerationPricing.image.credits', 113));

        $place = $campaign->places()->create(['name' => 'Lieu illustré']);
        $this->get(route('campaigns.places.show', [$campaign, $place]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('placeGenerationPricing.image.quality', 'low'));

        config(['services.openrouter.image_quality' => 'high']);
        $questUrl = route('campaigns.quests.index', $campaign);
        $this->get($questUrl)->assertInertia(fn (Assert $page) => $page
            ->where('questGenerationPricing.image.quality', 'high')
            ->where('placeGenerationPricing', null));
        $this->actingAs($player)->get($questUrl)
            ->assertInertia(fn (Assert $page) => $page->where('questGenerationPricing', null));
        $this->actingAs($gameMaster);

        config([
            'services.openrouter.model' => 'example/unpriced-model',
            'services.openrouter.image_resolution' => '2K',
        ]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('placeGenerationPricing.text.model', 'example/unpriced-model')
            ->where('placeGenerationPricing.text.usd', null)
            ->where('placeGenerationPricing.text.credits', null)
            ->where('placeGenerationPricing.image.usd', null));

        config(['services.openrouter.key' => null]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('placeGenerationPricing.text', null)
            ->where('placeGenerationPricing.image', null));

        $this->actingAs($player)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('placeGenerationPricing', null));
    }

    public function test_default_artwork_follows_the_campaign_system_on_every_load(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        $quest = $campaign->quests()->create([
            'title' => 'Une quête existante',
            'status' => 'proposed',
            'image_settings' => ['mode' => 'default', 'default_path' => '/images/legacy.png'],
        ]);

        foreach ([
            ['Dungeons & Dragons 5e', 'dnd5e'],
            ['L’Appel de Cthulhu', 'cthulhu'],
            ['Vampire : la Mascarade', 'vampire'],
            ['Star Wars', 'starwars'],
            ['AD&D', 'dnd5e'],
            ['Système inconnu', 'dnd5e'],
            [null, 'dnd5e'],
        ] as [$system, $artwork]) {
            $campaign->update(['game_type' => $system]);
            $cover = "/images/campaigns/campaign-default-{$artwork}-1024x600.webp";
            $questCover = "/images/campaigns/quests/quest-default-{$artwork}-1024x600.webp";
            $this->assertFileExists(public_path(ltrim($cover, '/')));
            $this->assertFileExists(public_path(ltrim($questCover, '/')));

            $this->actingAs($gameMaster);
            foreach (['dashboard', 'campaigns.index'] as $route) {
                $this->get(route($route))->assertInertia(fn (Assert $page) => $page
                    ->where('campaigns.0.image_url', $cover));
            }
            $this->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
                ->where('gameMasterCampaigns.0.image_url', $cover));
            foreach (['campaigns.show', 'campaigns.quests.index', 'campaigns.quests.show'] as $route) {
                $params = $route === 'campaigns.quests.show' ? [$campaign, $quest] : [$campaign];
                $this->get(route($route, $params))->assertInertia(fn (Assert $page) => $page
                    ->where('campaign.image_url', $cover)
                    ->where('defaultQuestImage', $questCover)
                    ->where('campaign.quests.0.id', $quest->getKey())
                    ->where('campaign.quests.0.image_url', $questCover));
            }
            $this->actingAs($player)->get(route('campaigns.quests.index', $campaign))
                ->assertInertia(fn (Assert $page) => $page->has('campaign.quests', 0));
        }
    }

    public function test_custom_campaign_artwork_takes_priority_for_members(): void
    {
        Storage::fake('local');
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        $path = $this->questImage()->store('campaign-maps', 'local');
        $campaign->update(['game_type' => 'Star Wars', 'map_path' => $path]);
        $url = route('campaigns.map', ['campaign' => $campaign, 'v' => sha1($path)], false);
        $guest = User::factory()->create();
        $this->actingAs($gameMaster)->post(route('campaigns.members.store', $campaign), [
            'email' => $guest->email,
        ])->assertRedirect();

        foreach (['dashboard', 'campaigns.index'] as $route) {
            $this->get(route($route))->assertInertia(fn (Assert $page) => $page
                ->where('campaigns.0.image_url', $url));
        }
        $this->actingAs($player)->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
            ->where('playerCampaigns.0.image_url', $url));
        $campaign->update(['game_type' => 'L’Appel de Cthulhu']);
        $this->get(route('campaigns.show', $campaign))->assertInertia(fn (Assert $page) => $page
            ->where('campaign.image_url', $url));
        $this->get($url)->assertOk();

        $this->actingAs($guest)->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
            ->where('invitations.0.image_url', '/images/campaigns/campaign-default-cthulhu-1024x600.webp'));
        $this->get($url)->assertForbidden();
    }

    public function test_replacing_and_removing_a_quest_image_cleans_up_old_files(): void
    {
        Storage::fake('local');
        [$campaign, $gameMaster] = $this->campaignWithMembers();
        $this->actingAs($gameMaster)->post(route('campaigns.quests.store', $campaign), [
            'title' => 'Un brouillon',
            'image_settings' => ['mode' => 'upload'],
            'image_file' => $this->questImage(),
        ])->assertRedirect();
        $quest = $campaign->quests()->sole();
        $previousPath = $quest->image_path ?? throw new \RuntimeException('Image de quête absente.');
        $saveUrl = route('campaigns.quests.save', [$campaign, $quest]);

        $this->post($saveUrl, [
            '_method' => 'PUT',
            'title' => 'Un brouillon',
            'status' => 'proposed',
            'image_settings' => ['mode' => 'upload'],
            'image_file' => $this->questImage(),
        ])->assertRedirect();
        $newPath = $quest->refresh()->image_path ?? throw new \RuntimeException('Image de remplacement absente.');
        Storage::disk('local')->assertMissing($previousPath);
        Storage::disk('local')->assertExists($newPath);

        $settings = ['mode' => 'generate', 'description' => 'Un pont dans la brume', 'style' => 'Gravure'];
        $this->put($saveUrl, [
            'title' => 'Un brouillon',
            'status' => 'proposed',
            'image_settings' => $settings,
        ])->assertRedirect();
        Storage::disk('local')->assertMissing($newPath);
        $this->assertNull($quest->refresh()->image_path);
        $this->assertSame($settings, $quest->image_settings);
    }

    private function questImage(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'quest.png',
            (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR58AAAAASUVORK5CYII='),
        );
    }

    public function test_place_details_are_scoped_and_only_game_masters_receive_secrets(): void
    {
        Storage::fake('local');
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        [$otherCampaign, , $outsider] = $this->campaignWithMembers();
        $neighbor = $campaign->places()->create(['name' => 'Bois voisin']);
        $foreignPlace = $otherCampaign->places()->create(['name' => 'Lieu extérieur']);
        $character = $campaign->characters()->create(['name' => 'Veilleur']);
        $draft = $campaign->quests()->create(['title' => 'Quête privée', 'status' => 'proposed']);
        $store = route('campaigns.places.store', $campaign);

        $this->actingAs($gameMaster)->post($store, [
            'name' => 'Forteresse',
            'details' => ['neighbor_ids' => [$foreignPlace->getKey()]],
        ])->assertSessionHasErrorsIn('place', 'details.neighbor_ids.0');

        $this->post($store, [
            'name' => 'Forteresse',
            'type' => 'building',
            'status' => 'visited',
            'summary' => 'Une forteresse isolée.',
            'description' => 'Le pont-levis grince.',
            'details' => [
                'region' => 'Hautes Terres',
                'access' => 'Par le pont-levis',
                'ambience' => 'Silencieuse',
                'points_of_interest' => [['name' => 'Tour', 'description' => 'En ruine']],
                'character_ids' => [$character->getKey()],
                'quest_ids' => [$draft->getKey()],
                'neighbor_ids' => [$neighbor->getKey()],
            ],
            'private_details' => ['clues' => 'Marque cachée', 'secrets' => 'Passage dérobé'],
            'image_file' => $this->questImage(),
        ])->assertRedirect();
        $place = $campaign->places()->where('name', 'Forteresse')->sole();
        $imagePath = $place->image_path ?? throw new \RuntimeException('Image du lieu absente.');
        $imageUrl = route('campaigns.places.image', [$campaign, $place]);
        $updateUrl = route('campaigns.places.update', [$campaign, $place]);
        Storage::disk('local')->assertExists($imagePath);

        $relativeImageUrl = route('campaigns.places.image', [
            'campaign' => $campaign,
            'place' => $place,
            'v' => sha1($imagePath),
        ], false);
        $this->get(route('campaigns.show', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('campaign.places.0.image_url')
                ->where('campaign.places.1.image_url', $relativeImageUrl)
                ->missing('campaign.places.1.image_path'));

        $this->get(route('campaigns.places.index', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->has('placeGenerationContext')
                ->where('campaign.places.1.type', 'building')
                ->where('campaign.places.1.details.region', 'Hautes Terres')
                ->where('campaign.places.1.details.access', 'Par le pont-levis')
                ->where('campaign.places.1.details.points_of_interest.0.name', 'Tour')
                ->where('campaign.places.1.private_details.secrets', 'Passage dérobé')
                ->where('campaign.places.1.image_url', $relativeImageUrl)
                ->has('campaign.places.1.update_url'));

        $this->actingAs($player)->get(route('campaigns.places.index', $campaign))
            ->assertInertia(fn (Assert $page) => $page
                ->where('placeGenerationContext', null)
                ->where('campaign.places.1.summary', 'Une forteresse isolée.')
                ->where('campaign.places.1.details.quest_ids', [])
                ->missing('campaign.places.1.private_details')
                ->missing('campaign.places.1.image_path')
                ->missing('campaign.places.1.update_url'));
        $this->get($imageUrl)->assertOk();
        $this->put($updateUrl, ['name' => 'Modification interdite'])->assertForbidden();
        $this->post($updateUrl, ['_method' => 'PUT', 'image_file' => $this->questImage()])->assertForbidden();
        $this->actingAs($outsider)->get($imageUrl)->assertForbidden();

        $this->actingAs($gameMaster)->put(route('campaigns.places.update', [$campaign, $foreignPlace]), [
            'name' => 'Modification hors campagne',
        ])->assertNotFound();
        $this->post($updateUrl, [
            '_method' => 'PUT',
            'name' => 'Forteresse révisée',
            'remove_image' => '1',
        ])->assertRedirect();
        $this->assertSame('Forteresse révisée', $place->refresh()->name);
        $this->assertNull($place->image_path);
        Storage::disk('local')->assertMissing($imagePath);

        $this->from(route('campaigns.places.show', [$campaign, $place]))
            ->post($updateUrl, ['_method' => 'PUT', 'image_file' => $this->questImage()])
            ->assertRedirect(route('campaigns.places.show', [$campaign, $place]))
            ->assertSessionHasNoErrors();
        $place->refresh();
        $this->assertSame('Forteresse révisée', $place->name);
        $this->assertSame('Le pont-levis grince.', $place->description);
        $this->assertSame('Hautes Terres', $place->details['region']);
        $bannerPath = $place->image_path ?? throw new RuntimeException('Image de bannière absente.');
        Storage::disk('local')->assertExists($bannerPath);
        $this->get($imageUrl)->assertOk();
    }

    public function test_place_activity_is_scoped_and_quick_notes_are_private(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        [$otherCampaign] = $this->campaignWithMembers();
        $place = $campaign->places()->create(['name' => 'Le port', 'status' => 'discovered']);
        $foreign = $otherCampaign->places()->create(['name' => 'Le phare']);
        $session = $campaign->gameSessions()->create(['played_at' => '2026-12-10 20:00:00']);
        $foreignSession = $otherCampaign->gameSessions()->create(['played_at' => '2026-12-10 20:00:00']);
        $foreignNote = $otherCampaign->notes()->create(['public_text' => 'Autre campagne']);
        $activity = route('campaigns.places.activity', [$campaign, $place]);
        $detail = route('campaigns.places.show', [$campaign, $place]);

        $this->actingAs($player)->post($activity, ['action' => 'visit'])->assertForbidden();
        $this->actingAs($gameMaster)->post(route('campaigns.places.activity', [$campaign, $foreign]), [
            'action' => 'note',
            'note' => 'Hors campagne',
        ])->assertNotFound();
        $this->post($activity, ['action' => 'note'])->assertSessionHasErrorsIn('place-activity', 'note');
        $this->post($activity, ['action' => 'visit', 'session_id' => $foreignSession->getKey()])
            ->assertSessionHasErrorsIn('place-activity', 'session_id');
        $this->post($activity, [
            'action' => 'visit',
            'visit_date' => '2026-12-10',
            'group' => 'Les veilleuses',
            'session_id' => $session->getKey(),
            'comment' => 'Arrivée au port',
        ])->assertRedirect();
        $this->post($activity, ['action' => 'visit'])->assertRedirect();
        $this->post($activity, ['action' => 'note', 'note' => 'Un passage caché'])->assertRedirect();
        $this->post($activity, [
            'action' => 'note',
            'note' => 'Arrivée confirmée',
            'visibility' => 'public',
            'session_id' => $session->getKey(),
        ])->assertRedirect();
        $publicNote = $campaign->notes()->where('public_text', 'Arrivée confirmée')->sole();
        $privateNote = $campaign->notes()->where('private_text', 'Un passage caché')->sole();
        $this->put(route('campaigns.places.update', [$campaign, $place]), [
            'name' => 'Le nouveau port',
            'details' => ['note_ids' => [$foreignNote->getKey()]],
        ])->assertSessionHasErrorsIn('place-'.$place->getKey(), 'details.note_ids.0');
        $this->put(route('campaigns.places.update', [$campaign, $place]), [
            'name' => 'Le nouveau port',
            'details' => [
                'region' => 'La côte',
                'interactions' => 'Interroger le gardien',
                'public_clues' => 'Une lettre scellée',
                'note_ids' => [$publicNote->getKey(), $privateNote->getKey()],
            ],
            'private_details' => ['secrets' => 'Passage sous le phare'],
        ])->assertRedirect();

        $this->get($detail)->assertInertia(fn (Assert $page) => $page
            ->where('campaign.places.0.status', 'visited')
            ->has('campaign.places.0.details.visits', 2)
            ->where('campaign.places.0.details.visits.0.group', 'Les veilleuses')
            ->where('campaign.places.0.private_details.secrets', 'Passage sous le phare')
            ->where('campaign.notes.1.private_text', 'Un passage caché')
            ->where('campaign.notes.0.game_session_id', $session->getKey())
            ->has('campaign.places.0.activity_url'));

        $this->actingAs($player)->get($detail)->assertInertia(fn (Assert $page) => $page
            ->has('campaign.places.0.details.visits', 2)
            ->where('campaign.places.0.details.interactions', 'Interroger le gardien')
            ->where('campaign.places.0.details.public_clues', 'Une lettre scellée')
            ->where('campaign.places.0.details.note_ids', [$publicNote->getKey()])
            ->has('campaign.notes', 1)
            ->missing('campaign.notes.0.private_text')
            ->missing('campaign.places.0.private_details')
            ->missing('campaign.places.0.activity_url'));
    }

    public function test_place_and_quest_pages_and_sidebar_respect_campaign_permissions(): void
    {
        [$campaign, $gameMaster, $player] = $this->campaignWithMembers();
        [$otherCampaign, $outsider] = $this->campaignWithMembers();
        $place = $campaign->places()->create([
            'name' => 'Le phare',
            'private_details' => ['secrets' => 'Le sous-sol est hanté'],
        ]);
        $published = $campaign->quests()->create([
            'title' => 'La traversée',
            'status' => 'saved',
            'details' => ['private_notes' => 'Le capitaine ment'],
        ]);
        $draft = $campaign->quests()->create(['title' => 'Le brouillon secret', 'status' => 'proposed']);
        $otherPlace = $otherCampaign->places()->create(['name' => 'Lieu extérieur']);
        $otherQuest = $otherCampaign->quests()->create(['title' => 'Quête extérieure', 'status' => 'saved']);
        $placeUrl = route('campaigns.places.show', [$campaign, $place]);
        $questUrl = route('campaigns.quests.show', [$campaign, $published]);
        $draftUrl = route('campaigns.quests.show', [$campaign, $draft]);

        $this->actingAs($player)->get($placeUrl)
            ->assertInertia(fn (Assert $page) => $page
                ->where('section', 'places')
                ->where('sectionItem.name', 'Le phare')
                ->missing('campaign.places.0.private_details')
                ->has('navigationCampaigns.0.places', 1)
                ->has('navigationCampaigns.0.quests', 1)
                ->where('navigationCampaigns.0.quests.0.name', 'La traversée'));
        $this->get($questUrl)->assertInertia(fn (Assert $page) => $page
            ->where('sectionItem.name', 'La traversée')
            ->missing('campaign.quests.0.details')
            ->has('campaign.quests', 1));
        $this->get($draftUrl)->assertNotFound();

        $this->actingAs($gameMaster)->get($draftUrl)
            ->assertInertia(fn (Assert $page) => $page
                ->where('sectionItem.name', 'Le brouillon secret')
                ->has('navigationCampaigns.0.quests', 2)
                ->where('campaign.quests.1.details.private_notes', 'Le capitaine ment'));
        $this->get($placeUrl)->assertInertia(fn (Assert $page) => $page
            ->where('campaign.places.0.private_details.secrets', 'Le sous-sol est hanté'));
        $this->get(route('campaigns.places.show', [$campaign, $otherPlace]))->assertNotFound();
        $this->get(route('campaigns.quests.show', [$campaign, $otherQuest]))->assertNotFound();

        $this->actingAs($outsider)->get($placeUrl)->assertForbidden();
        $this->get($questUrl)->assertForbidden();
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
            ->assertForbidden();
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
