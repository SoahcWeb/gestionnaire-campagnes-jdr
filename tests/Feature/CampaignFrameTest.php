<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CampaignFrameTest extends TestCase
{
    use RefreshDatabase;

    public static function systems(): array
    {
        return [
            'AD&D' => ['AD&D', 'adnd', ['mountain', 'nautical', 'royal'], 'forest'],
            'Star Wars' => ['Star Wars', 'starwars', ['forest', 'mountain', 'royal'], 'nautical'],
            'Vampire' => ['Vampire : la Mascarade', 'vampire', ['forest', 'mountain', 'royal'], 'nautical'],
            'Cthulhu' => ['L’Appel de Cthulhu', 'cthulhu', ['forest', 'mountain', 'royal'], 'nautical'],
        ];
    }

    #[DataProvider('systems')]
    public function test_creation_persists_a_frame_and_both_pages_use_it(string $system, string $suffix, array $frames, string $incompatible): void
    {
        $creator = User::factory()->create();
        $response = $this->actingAs($creator)->post(route('campaigns.store'), [
            'name' => 'Les Archives',
            'game_type' => $system,
        ]);
        $campaign = Campaign::query()->sole();
        $response->assertRedirect(route('campaigns.show', $campaign));
        $this->assertContains($campaign->frame, $frames);
        $this->assertNotSame($incompatible, $campaign->frame);

        foreach ($frames as $frame) {
            $this->assertFileExists(public_path("images/dashboard/campaign-frames/campaign-frame-{$frame}-{$suffix}.png"));
        }

        $this->post(route('logout'))->assertRedirect();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->actingAs($creator);

        foreach (['dashboard', 'campaigns.index', 'dashboard'] as $route) {
            $this->get(route($route))->assertInertia(fn (Assert $page) => $page
                ->where('campaigns.0.id', $campaign->id)
                ->where('campaigns.0.frame', $campaign->frame)
                ->where('campaigns.0.frame_image', "/images/dashboard/campaign-frames/campaign-frame-{$campaign->frame}-{$suffix}.png")
                ->where('campaigns.0.role', 'game_master')
                ->where('campaigns.0.game_type', $system)
                ->where('campaigns.0.members_count', 1));
        }
        $this->assertSame($campaign->frame, $campaign->fresh()->frame);
    }

    #[DataProvider('systems')]
    public function test_backfill_only_replaces_missing_or_incompatible_frames(string $system, string $suffix, array $frames, string $incompatible): void
    {
        $missing = Campaign::create(['name' => 'Sans cadre', 'game_type' => $system]);
        $legacy = Campaign::create(['name' => 'Ancien cadre', 'game_type' => $system, 'frame' => $incompatible]);
        $compatible = Campaign::create(['name' => 'Cadre compatible', 'game_type' => $system, 'frame' => $frames[0]]);
        $other = Campaign::create(['name' => 'Autre système', 'game_type' => 'Dungeons & Dragons 5e', 'frame' => 'nautical']);

        $migration = require database_path('migrations/2026_12_19_000001_backfill_campaign_frames_by_game_system.php');
        $migration->up();

        $missing->refresh();
        $legacy->refresh();
        $this->assertContains($missing->frame, $frames);
        $this->assertContains($legacy->frame, $frames);
        $this->assertSame($frames[0], $compatible->fresh()->frame);
        $this->assertSame('nautical', $other->fresh()->frame);
        $this->assertNull($other->fresh()->illustratedFramePath());

        $migration->up();

        $this->assertSame($missing->frame, $missing->fresh()->frame);
        $this->assertSame($legacy->frame, $legacy->fresh()->frame);
    }
}
