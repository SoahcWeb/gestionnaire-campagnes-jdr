<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampaignBannerImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_game_master_can_replace_campaign_banner_image_and_it_persists(): void
    {
        Storage::fake('local');
        [$campaign, $master] = $this->campaign();

        $this->actingAs($master)
            ->put(route('campaigns.banner-image.update', $campaign), [
                'image_file' => $this->validPng(),
            ])
            ->assertRedirect();

        $campaign->refresh();
        $this->assertNotNull($campaign->map_path);
        Storage::disk('local')->assertExists($campaign->map_path);
    }

    public function test_banner_image_rejects_invalid_files_and_unauthorized_users(): void
    {
        Storage::fake('local');
        [$campaign, $master, $player] = $this->campaign(true);
        $url = route('campaigns.banner-image.update', $campaign);

        $this->actingAs($master)->put($url, [
            'image_file' => UploadedFile::fake()->createWithContent('banner.gif', 'not an image'),
        ])->assertSessionHasErrors('image_file');

        $this->actingAs($player)->put($url, [
            'image_file' => $this->validPng(),
        ])->assertForbidden();

        $this->assertNull($campaign->fresh()->map_path);
    }

    private function campaign(bool $withPlayer = false): array
    {
        $master = User::factory()->create();
        $campaign = Campaign::create(['created_by' => $master->id, 'name' => 'Bannière']);
        $campaign->members()->attach($master, ['role' => CampaignRole::GameMaster->value]);
        $result = [$campaign, $master];
        if ($withPlayer) {
            $player = User::factory()->create();
            $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);
            $result[] = $player;
        }

        return $result;
    }

    private function validPng(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'banner.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII='),
        );
    }
}
