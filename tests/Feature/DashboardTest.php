<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_dashboard_counts_and_activity_are_limited_to_accessible_campaigns(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::create(['name' => 'Campagne accessible', 'created_by' => $user->id]);
        $campaign->members()->attach($user, ['role' => 'player']);
        $hidden = Campaign::create(['name' => 'Campagne inaccessible', 'created_by' => User::factory()->create()->id]);

        $campaign->quests()->create(['title' => 'Quête enregistrée', 'status' => 'saved']);
        $campaign->quests()->create(['title' => 'Proposition privée', 'status' => 'proposed']);
        $hidden->quests()->create(['title' => 'Quête inaccessible', 'status' => 'saved']);
        $campaign->gameSessions()->create(['played_at' => now()->subDay()]);
        $nextSession = now()->addDays(2)->startOfSecond();
        $campaign->gameSessions()->create(['played_at' => $nextSession]);
        $hidden->gameSessions()->create(['played_at' => now()->addDay()]);

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('campaigns', 1)
            ->where('activeQuestCount', 1)
            ->where('nextSession.campaign', $campaign->name)
            ->where('nextSession.at', $nextSession->toISOString())
            ->has('activity', 1)
            ->where('activity.0.summary', 'Quête enregistrée'));
    }
}
