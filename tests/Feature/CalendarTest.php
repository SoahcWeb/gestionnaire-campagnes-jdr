<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(User $master): Campaign
    {
        $campaign = Campaign::create(['created_by' => $master->id, 'name' => 'Dark Moon', 'game_type' => 'Star Wars']);
        $campaign->members()->attach($master, ['role' => CampaignRole::GameMaster->value]);

        return $campaign;
    }

    private function sessionData(Campaign $campaign): array
    {
        return [
            'campaign_id' => $campaign->id,
            'title' => 'Dans les étoiles',
            'number' => 4,
            'date' => '2027-01-02',
            'start_time' => '22:30',
            'end_time' => '02:30',
            'timezone' => 'Europe/Brussels',
            'status' => 'confirmed',
            'type' => 'online',
            'location' => 'https://example.test/meeting',
            'description' => 'Description pour le groupe',
            'notes' => 'Notes réservées au maître de jeu',
            'participant_count' => 5,
        ];
    }

    public function test_master_can_create_edit_and_find_the_same_session_in_the_campaign(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 27));
        $master = User::factory()->create();
        $campaign = $this->campaign($master);

        $this->actingAs($master)->get(route('calendar', ['create' => 1, 'campaign' => $campaign->id]))
            ->assertInertia(fn (Assert $page) => $page->component('Calendar')
                ->where('initialCampaign', $campaign->id)->where('openCreate', true)
                ->where('campaigns.0.game_type', 'Star Wars')->has('sessions', 0));

        $this->post(route('calendar.sessions.store'), [
            ...$this->sessionData($campaign), 'return_to_campaign' => true,
        ])->assertSessionHasNoErrors()->assertRedirect(route('campaigns.show', $campaign));
        $session = $campaign->gameSessions()->sole();
        $this->assertSame('2027-01-02 21:30:00', $session->played_at->toDateTimeString());
        $this->assertSame('2027-01-03 01:30:00', $session->ends_at->toDateTimeString());

        $this->get(route('calendar', ['session' => $session->id]))->assertInertia(fn (Assert $page) => $page
            ->where('sessions.0.id', $session->id)
            ->where('sessions.0.date', '2027-01-02')
            ->where('sessions.0.end_date', '2027-01-03')
            ->where('sessions.0.duration', 240)
            ->where('sessions.0.participant_count', 5)
            ->where('sessions.0.status', 'confirmed')
            ->where('sessions.0.notes', 'Notes réservées au maître de jeu'));

        $this->get(route('campaigns.show', $campaign))->assertInertia(fn (Assert $page) => $page
            ->where('campaign.next_session_id', $session->id)
            ->where('campaign.session_timeline.0.id', $session->id)
            ->where('campaign.session_timeline.0.status', 'confirmed'));

        $this->put(route('calendar.sessions.update', $session), [
            ...$this->sessionData($campaign),
            'status' => 'completed',
            'title' => 'Retour sur Terre',
            'notes' => null,
        ])->assertRedirect(route('calendar', ['session' => $session->id]));

        $this->get(route('calendar'))->assertInertia(fn (Assert $page) => $page
            ->where('sessions.0.status', 'completed')->where('sessions.0.title', 'Retour sur Terre')
            ->where('sessions.0.notes', null));
        $this->get(route('campaigns.show', $campaign))->assertInertia(fn (Assert $page) => $page
            ->where('campaign.session_timeline.0.id', $session->id)
            ->where('campaign.session_timeline.0.title', 'Retour sur Terre')
            ->where('campaign.session_timeline.0.status', 'completed'));
    }

    public function test_players_and_pending_invitees_cannot_write_or_read_private_notes(): void
    {
        $master = User::factory()->create();
        $player = User::factory()->create();
        $invitee = User::factory()->create();
        $outside = User::factory()->create();
        $campaign = $this->campaign($master);
        $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);
        $invitee->invitedCampaigns()->attach($campaign, ['role' => CampaignRole::Player->value, 'pending' => true]);
        $session = $campaign->gameSessions()->create(['played_at' => now()->subDay(), 'notes' => 'Secret']);
        $future = $campaign->gameSessions()->create(['played_at' => now()->addDay()]);

        $this->actingAs($player)->get(route('calendar', ['create' => 1, 'campaign' => $campaign->id]))->assertInertia(fn (Assert $page) => $page
            ->where('initialCampaign', null)
            ->has('sessions', 2)->where('sessions.0.id', $session->id)->missing('sessions.0.notes')
            ->where('sessions.0.status', 'completed')->where('sessions.0.can_edit', false)
            ->where('sessions.1.id', $future->id)->where('sessions.1.status', 'planned'));
        $this->postJson(route('calendar.sessions.store'), $this->sessionData($campaign))->assertForbidden();
        $this->putJson(route('calendar.sessions.update', $session), $this->sessionData($campaign))->assertForbidden();

        foreach ([$invitee, $outside] as $user) {
            $this->actingAs($user)->get(route('calendar', ['session' => $session->id, 'campaign' => $campaign->id]))
                ->assertInertia(fn (Assert $page) => $page->has('sessions', 0)->has('campaigns', 0)->where('initialCampaign', null));
            $this->putJson(route('calendar.sessions.update', $session), $this->sessionData($campaign))->assertForbidden();
        }
    }

    public function test_invalid_status_and_nonexistent_local_time_are_rejected(): void
    {
        $master = User::factory()->create();
        $campaign = $this->campaign($master);
        $data = $this->sessionData($campaign);
        $this->actingAs($master)->postJson(route('calendar.sessions.store'), [...$data, 'status' => 'draft'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson(route('calendar.sessions.store'), [
            ...$data,
            'date' => '2027-03-28',
            'start_time' => '02:30',
            'end_time' => '04:30',
        ])->assertUnprocessable()->assertJsonValidationErrors('start_time');
        $this->assertDatabaseCount('game_sessions', 0);
    }
}
