<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CampaignSessionTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_chooses_nearest_scheduled_session_and_updates_after_reload(): void
    {
        $master = User::factory()->create();
        $campaign = Campaign::create(['created_by' => $master->id, 'name' => 'Chronologie']);
        $campaign->members()->attach($master, ['role' => CampaignRole::GameMaster->value]);
        $this->actingAs($master);
        $url = route('campaigns.show', $campaign);

        $this->get($url)->assertInertia(fn (Assert $page) => $page->has('campaign.session_timeline', 0)
            ->where('campaign.next_session_id', null));

        $played = $campaign->gameSessions()->create(['played_at' => now()->subDay()]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('campaign.session_timeline', 1)
            ->where('campaign.session_timeline.0.id', $played->id)
            ->where('campaign.session_timeline.0.number', 1)
            ->where('campaign.next_session_id', null));

        $later = $campaign->gameSessions()->create(['played_at' => now()->addDays(3), 'status' => 'confirmed']);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('campaign.next_session_id', $later->id));
        $cancelled = $campaign->gameSessions()->create(['played_at' => now()->addHour(), 'status' => 'cancelled']);
        $next = $campaign->gameSessions()->create(['played_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);

        $this->get($url)->assertInertia(fn (Assert $page) => $page->has('campaign.session_timeline', 4)
            ->where('campaign.session_timeline.1.id', $cancelled->id)
            ->where('campaign.session_timeline.2.id', $next->id)
            ->where('campaign.session_timeline.2.end_time', $next->ends_at->format('H:i'))
            ->has('campaign.session_timeline.2.notes', 0)
            ->where('campaign.next_session_id', $next->id));
    }

    public function test_timeline_groups_visible_notes_per_session_and_links_places(): void
    {
        $master = User::factory()->create();
        $player = User::factory()->create();
        $campaign = Campaign::create(['created_by' => $master->id, 'name' => 'Chronologie']);
        $campaign->members()->attach($master, ['role' => CampaignRole::GameMaster->value]);
        $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);
        $other = Campaign::create(['created_by' => $master->id, 'name' => 'Autre campagne']);
        $other->gameSessions()->create(['played_at' => now()->subWeek()]);

        $latest = $campaign->gameSessions()->create(['played_at' => now()->subDay()]);
        $first = $campaign->gameSessions()->create(['played_at' => now()->subDays(2), 'notes' => 'Historique secret']);
        $place = $campaign->places()->create(['name' => 'Bibliothèque']);
        $campaign->notes()->create([
            'game_session_id' => $first->id,
            'campaign_place_id' => $place->id,
            'public_text' => 'Une piste découverte.',
            'private_text' => 'Identité du témoin',
        ]);
        $campaign->notes()->create([
            'game_session_id' => $first->id,
            'campaign_place_id' => $place->id,
            'public_text' => 'La piste est confirmée.',
        ]);
        $campaign->notes()->create(['game_session_id' => $first->id, 'private_text' => 'Note entièrement privée']);
        $url = route('campaigns.show', $campaign);
        $placeUrl = route('campaigns.places.show', [$campaign, $place], false);

        $this->actingAs($master)->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('campaign.session_timeline', 2)
            ->where('campaign.session_timeline.0.id', $first->id)
            ->where('campaign.session_timeline.0.private_notes', 'Historique secret')
            ->has('campaign.session_timeline.0.notes', 3)
            ->where('campaign.session_timeline.0.notes.0.private_text', 'Identité du témoin')
            ->has('campaign.session_timeline.0.places', 1)
            ->where('campaign.session_timeline.0.places.0.url', $placeUrl)
            ->where('campaign.session_timeline.1.id', $latest->id)
            ->where('campaign.session_timeline.1.number', 2));

        $this->actingAs($player)->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('campaign.session_timeline.0.notes', 2)
            ->where('campaign.session_timeline.0.notes.0.public_text', 'Une piste découverte.')
            ->missing('campaign.session_timeline.0.notes.0.private_text')
            ->missing('campaign.session_timeline.0.private_notes')
            ->where('campaign.session_timeline.0.places.0.url', $placeUrl));
        $this->get($placeUrl)->assertOk();

        $store = route('campaigns.notes.store', $campaign);
        $data = ['game_session_id' => $latest->id, 'public_text' => 'Compte rendu'];
        $this->post($store, $data)->assertForbidden();
        $this->actingAs($master)->from($url)->post($store, [
            ...$data, 'game_session_id' => $other->gameSessions()->sole()->id,
        ])->assertSessionHasErrorsIn('note-session-'.$other->gameSessions()->sole()->id, 'game_session_id');
        $this->from($url)->post($store, $data)->assertRedirect($url);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('campaign.session_timeline.1.notes.0.public_text', 'Compte rendu'));
    }
}
