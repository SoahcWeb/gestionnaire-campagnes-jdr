<?php

namespace Database\Seeders;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory(10)->create();

        $gameMaster = User::query()->where('email', 'test@example.com')->first()
            ?? User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $player = User::query()->where('email', 'player@example.com')->first()
            ?? User::factory()->create([
                'name' => 'Player User',
                'email' => 'player@example.com',
            ]);

        foreach ([$gameMaster, $player] as $user) {
            $user->forceFill([
                'password' => 'password',
                'email_verified_at' => now(),
            ])->save();
        }

        $campaign = Campaign::query()->firstOrCreate(
            [
                'created_by' => $gameMaster->getKey(),
                'name' => 'Campagne de démonstration',
            ],
            [
                'description' => 'Campagne de test pour essayer les rôles de maître de jeu et de joueur.',
                'context' => '',
            ],
        );

        $campaign->members()->syncWithoutDetaching([
            $gameMaster->getKey() => ['role' => CampaignRole::GameMaster->value],
            $player->getKey() => ['role' => CampaignRole::Player->value],
        ]);
    }
}
