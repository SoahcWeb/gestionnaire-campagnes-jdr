<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MyGamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_recipient_can_see_and_accept_an_invitation(): void
    {
        [$master, $recipient, $other] = User::factory()->count(3)->create()->all();
        $campaign = $this->campaignFor($master);
        $campaign->members()->attach($other, ['role' => CampaignRole::Player->value]);
        $campaign->notes()->create(['private_text' => 'Secret du maître du jeu']);
        $campaign->gameSessions()->create(['played_at' => now()->subDay()]);
        $nextSession = now()->addDay()->startOfSecond();
        $campaign->gameSessions()->create(['played_at' => $nextSession]);
        $campaign->gameSessions()->create(['played_at' => now()->addDays(3)]);

        $this->actingAs($master)
            ->post(route('campaigns.members.store', $campaign), ['email' => $recipient->email])
            ->assertRedirect();
        $this->post(route('campaigns.members.store', $campaign), ['email' => $recipient->email])
            ->assertSessionHasErrors('email');
        $this->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
            ->has('invitations', 0)
            ->has('playerCampaigns', 0)
            ->has('gameMasterCampaigns', 1)
            ->where('gameMasterCampaigns.0.players_count', 1));
        $this->post(route('my-games.invitations.accept', $campaign))->assertNotFound();

        $this->actingAs($other)->delete(route('my-games.invitations.decline', $campaign))->assertNotFound();
        $this->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
            ->has('invitations', 0)
            ->where('playerCampaigns.0.id', $campaign->id));

        $this->actingAs($recipient)->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
            ->component('MyGames')
            ->has('invitations', 1)
            ->where('invitations.0.game_master', $master->name)
            ->where('invitations.0.players_count', 1)
            ->where('invitations.0.frame_image', '/images/dashboard/campaign-frames/campaign-frame-royal-adnd.png')
            ->where('invitations.0.next_session_at', $nextSession->toISOString())
            ->missing('invitations.0.notes')
            ->has('playerCampaigns', 0)
            ->has('gameMasterCampaigns', 0));
        $this->get(route('campaigns.show', $campaign))->assertForbidden();
        $this->get(route('campaigns.notes.index', $campaign))->assertForbidden();

        $this->post(route('my-games.invitations.accept', $campaign))->assertRedirect(route('my-games'));
        $this->post(route('my-games.invitations.accept', $campaign))->assertNotFound();
        $this->delete(route('my-games.invitations.decline', $campaign))->assertNotFound();
        $this->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
            ->has('invitations', 0)
            ->has('playerCampaigns', 1)
            ->where('playerCampaigns.0.id', $campaign->id)
            ->has('gameMasterCampaigns', 0));
        $this->get(route('campaigns.notes.index', $campaign))->assertInertia(fn (Assert $page) => $page
            ->where('permissions.edit', false)
            ->has('campaign.notes', 0));
        $this->post(route('campaigns.notes.store', $campaign))->assertForbidden();
    }

    public function test_declining_an_invitation_does_not_grant_access(): void
    {
        [$master, $recipient] = User::factory()->count(2)->create()->all();
        $campaign = $this->campaignFor($master);
        $this->actingAs($master)->post(route('campaigns.members.store', $campaign), ['email' => $recipient->email]);

        $this->actingAs($recipient)
            ->delete(route('my-games.invitations.decline', $campaign))
            ->assertRedirect(route('my-games'));
        $this->get(route('my-games'))->assertInertia(fn (Assert $page) => $page
            ->has('invitations', 0)
            ->has('playerCampaigns', 0));
        $this->post(route('my-games.invitations.accept', $campaign))->assertNotFound();
        $this->get(route('campaigns.show', $campaign))->assertForbidden();
    }

    public function test_my_games_and_invitation_responses_require_authentication(): void
    {
        $campaign = $this->campaignFor(User::factory()->create());

        $this->get(route('my-games'))->assertRedirect(route('login'));
        $this->post(route('my-games.invitations.accept', $campaign))->assertRedirect(route('login'));
        $this->delete(route('my-games.invitations.decline', $campaign))->assertRedirect(route('login'));
    }

    private function campaignFor(User $master): Campaign
    {
        $campaign = Campaign::create([
            'name' => 'La Couronne des Âges',
            'created_by' => $master->id,
            'game_type' => 'AD&D',
            'frame' => 'royal',
        ]);
        $campaign->members()->attach($master, ['role' => CampaignRole::GameMaster->value]);

        return $campaign;
    }
}
