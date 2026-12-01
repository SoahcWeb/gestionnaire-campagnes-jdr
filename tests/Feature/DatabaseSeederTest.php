<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_a_game_master_and_player_for_the_demo_campaign(): void
    {
        $seeder = app(DatabaseSeeder::class);
        $seeder->run();
        $seeder->run();

        $gameMaster = User::query()->where('email', 'test@example.com')->firstOrFail();
        $player = User::query()->where('email', 'player@example.com')->firstOrFail();
        $campaign = Campaign::query()
            ->where('created_by', $gameMaster->getKey())
            ->where('name', 'Campagne de démonstration')
            ->firstOrFail();

        $this->assertTrue(Hash::check('password', $gameMaster->password));
        $this->assertTrue(Hash::check('password', $player->password));
        $this->assertNotNull($gameMaster->email_verified_at);
        $this->assertNotNull($player->email_verified_at);
        $this->assertDatabaseHas('campaign_user', [
            'campaign_id' => $campaign->getKey(),
            'user_id' => $gameMaster->getKey(),
            'role' => CampaignRole::GameMaster->value,
        ]);
        $this->assertDatabaseHas('campaign_user', [
            'campaign_id' => $campaign->getKey(),
            'user_id' => $player->getKey(),
            'role' => CampaignRole::Player->value,
        ]);
        $this->assertSame(1, Campaign::query()
            ->where('created_by', $gameMaster->getKey())
            ->where('name', 'Campagne de démonstration')
            ->count());
    }
}
