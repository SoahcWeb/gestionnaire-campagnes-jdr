<?php

namespace Tests\Feature\Settings;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_is_stored_in_lowercase_so_the_user_can_still_log_in()
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'Test@Example.com',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('test@example.com', $user->refresh()->email);

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'Test@Example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_must_be_unique_regardless_of_case()
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'Taken@Example.com',
            ]);

        $response
            ->assertSessionHasErrors('email')
            ->assertRedirect(route('profile.edit'));
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh());
    }

    public function test_account_deletion_transfers_shared_campaigns_and_only_deletes_confirmed_solo_campaigns(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $invitee = User::factory()->create();
        $solo = Campaign::create(['name' => 'Solo', 'created_by' => $owner->id, 'map_path' => 'solo.png']);
        $shared = Campaign::create(['name' => 'Partagée', 'created_by' => $owner->id, 'map_path' => 'shared.png']);
        foreach ([$solo, $shared] as $campaign) {
            $campaign->members()->attach($owner, ['role' => CampaignRole::GameMaster->value]);
            $session = $campaign->gameSessions()->create(['played_at' => now()]);
            $place = $campaign->places()->create(['name' => 'Lieu', 'image_path' => "{$campaign->id}.png"]);
            Storage::disk('local')->put("{$campaign->id}.png", 'image');
            $campaign->notes()->create(['public_text' => 'Note', 'game_session_id' => $session->id, 'campaign_place_id' => $place->id]);
            Storage::disk('local')->put($campaign->map_path, 'image');
        }
        $shared->members()->attach($member, ['role' => CampaignRole::Player->value]);
        $shared->members()->attach($invitee, ['role' => CampaignRole::Player->value, 'pending' => true]);

        $this->actingAs($owner)->delete(route('profile.destroy'), [
            'password' => 'password',
            'campaign_actions' => [$solo->id => 0, $shared->id => $member->id],
        ])->assertSessionHasErrors('confirm_campaign_deletion');

        $this->delete(route('profile.destroy'), [
            'password' => 'password',
            'campaign_actions' => [$solo->id => 0, $shared->id => $invitee->id],
            'confirm_campaign_deletion' => '1',
        ])->assertSessionHasErrors('campaign_actions');
        $this->assertNotNull($solo->fresh());
        Storage::disk('local')->assertExists('solo.png');

        $this->delete(route('profile.destroy'), [
            'password' => 'password',
            'campaign_actions' => [$solo->id => 0, $shared->id => $member->id],
            'confirm_campaign_deletion' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('home'));

        $this->assertNull($owner->fresh());
        $this->assertNull($solo->fresh());
        $this->assertSame($member->id, $shared->fresh()->created_by);
        $this->assertTrue($shared->gameMasters()->whereKey($member->id)->exists());
        $this->assertDatabaseMissing('campaign_user', ['user_id' => $owner->id]);
        $this->assertDatabaseHas('campaign_user', ['user_id' => $invitee->id, 'campaign_id' => $shared->id, 'pending' => true]);
        $this->assertDatabaseMissing('game_sessions', ['campaign_id' => $solo->id]);
        $this->assertDatabaseMissing('campaign_notes', ['campaign_id' => $solo->id]);
        $this->assertSame(1, $shared->gameSessions()->count());
        $this->assertSame(1, $shared->notes()->count());
        Storage::disk('local')->assertMissing(['solo.png', "{$solo->id}.png"]);
        Storage::disk('local')->assertExists(['shared.png', "{$shared->id}.png"]);
    }
}
