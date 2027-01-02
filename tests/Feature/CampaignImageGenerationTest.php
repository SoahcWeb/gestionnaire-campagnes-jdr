<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class CampaignImageGenerationTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0RgAAAAASUVORK5CYII=';

    private const ENDPOINT = 'https://openrouter.ai/api/v1/images';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.openrouter.key' => 'fake-image-key',
            'services.openrouter.image_model' => 'black-forest-labs/flux-3-1-image',
            'services.openrouter.image_quality' => 'low',
            'services.openrouter.image_resolution' => '1K',
            'services.openrouter.base_url' => 'https://openrouter.ai/api/v1',
            'inertia.ssr.enabled' => false,
        ]);
        Cache::flush();
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    public function test_private_previews_use_one_image_and_only_save_on_form_submission(): void
    {
        [$campaign, $gm, $player] = $this->campaign();
        $initialPlace = $campaign->places()->create(['name' => 'Le phare']);
        $draft = $campaign->quests()->create([
            'title' => 'La cloche',
            'status' => 'proposed',
            'summary' => 'Explorer le port',
            'details' => ['private_notes' => 'Trahison secrète', 'start_place_id' => $initialPlace->id],
        ]);
        Http::fake([self::ENDPOINT => Http::response(['data' => [['b64_json' => self::PNG]], 'usage' => ['cost' => 0.04]])]);

        $previewRequests = [
            [route('campaigns.images.generate'), ['name' => 'Les Brumes', 'game_type' => 'L’Appel de Cthulhu']],
            [route('campaigns.content.images.generate', [$campaign, 'place']), ['name' => 'Les Docks']],
            [route('campaigns.content.images.generate', [$campaign, 'quest']), ['item_id' => $draft->id]],
        ];
        foreach ($previewRequests as [$url, $payload]) {
            $this->actingAs($gm)->postJson($url, $payload)->assertOk()
                ->assertHeader('Content-Type', 'image/png')
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertContent($this->png());
        }
        $this->assertDatabaseCount('campaigns', 1);
        $this->assertDatabaseCount('campaign_places', 1);
        $this->assertDatabaseCount('quests', 1);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertSentCount(3);
        foreach (Http::recorded() as $index => [$request]) {
            $this->assertSame(self::ENDPOINT, $request->url());
            $this->assertSame('black-forest-labs/flux-3-1-image', $request['model']);
            $this->assertSame('low', $request['quality']);
            $this->assertSame('1K', $request['resolution']);
            $this->assertSame(1, $request['n']);
            $this->assertSame('b64_json', $request['response_format']);
            $this->assertSame($index === 1 ? '16:9' : '3:2', $request['aspect_ratio']);
        }
        Http::assertSent(fn (Request $request) => str_contains($request['prompt'], 'Horreur cosmique'));
        Http::assertSent(fn (Request $request) => str_contains($request['prompt'], 'Lieu associé : Le phare')
            && ! str_contains($request['prompt'], 'Trahison secrète'));

        $this->post(route('campaigns.store'), [
            'name' => 'Les Brumes',
            'settings' => ['map_mode' => 'upload'],
            'map_file' => $this->file(),
        ])->assertRedirect();
        $newCampaign = Campaign::where('name', 'Les Brumes')->sole();
        $this->assertTrue($newCampaign->ai_image_generated);
        Storage::disk('local')->assertExists((string) $newCampaign->map_path);
        $this->get(route('campaigns.map', $newCampaign))->assertOk()->assertStreamedContent($this->png());

        $this->post(route('campaigns.places.store', $campaign), [
            'name' => 'Les Docks', 'image_file' => $this->file(),
        ])->assertRedirect();
        $place = $campaign->places()->where('name', 'Les Docks')->sole();
        $this->actingAs($player)->get(route('campaigns.places.image', [$campaign, $place]))
            ->assertOk()->assertStreamedContent($this->png());

        $this->actingAs($gm)->post(route('campaigns.quests.store', $campaign), [
            'title' => 'La Traversée', 'image_settings' => ['mode' => 'upload'], 'image_file' => $this->file(),
        ])->assertRedirect();
        $quest = $campaign->quests()->where('title', 'La Traversée')->sole();
        $this->assertTrue($quest->ai_image_generated);
        $this->get(route('campaigns.quests.image', [$campaign, $quest]))->assertOk()->assertStreamedContent($this->png());
        $this->actingAs($player)->get(route('campaigns.quests.image', [$campaign, $quest]))->assertForbidden();
    }

    public function test_image_quality_and_resolution_follow_configuration(): void
    {
        [, $gm] = $this->campaign();
        config([
            'services.openrouter.image_quality' => 'high',
            'services.openrouter.image_resolution' => '1.5K',
        ]);
        Http::fake([self::ENDPOINT => Http::response(['data' => [['b64_json' => self::PNG]]])]);

        $this->actingAs($gm)->postJson(route('campaigns.images.generate'))->assertOk();
        Http::assertSent(fn (Request $request) => $request['quality'] === 'high'
            && $request['resolution'] === '1.5K' && $request['n'] === 1);
    }

    public function test_only_authorized_users_can_generate_for_scoped_elements(): void
    {
        [$campaign, $gm, $player] = $this->campaign();
        [$other] = $this->campaign();
        $foreign = $other->places()->create(['name' => 'Lieu extérieur']);
        $place = route('campaigns.content.images.generate', [$campaign, 'place']);
        $quest = route('campaigns.content.images.generate', [$campaign, 'quest']);
        Http::fake();

        $this->postJson(route('campaigns.images.generate'))->assertUnauthorized();
        $this->actingAs($player)->postJson($place)->assertForbidden();
        $this->postJson($quest)->assertForbidden();
        $this->actingAs($gm)->postJson($place, ['item_id' => $foreign->id])->assertNotFound();
        $this->postJson($quest, ['start_place_id' => $foreign->id])->assertUnprocessable();
        $this->postJson($place, ['direction' => str_repeat('a', 501)])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_provider_errors_and_invalid_images_do_not_store_a_preview(): void
    {
        [, $gm] = $this->campaign();
        $url = route('campaigns.images.generate');
        Http::fake([self::ENDPOINT => Http::sequence()
            ->push(['error' => ['message' => 'Détail privé']], 402)
            ->pushStatus(429)
            ->pushFailedConnection()
            ->push(['unexpected' => true])
            ->push(['data' => [['b64_json' => base64_encode('<svg/>')]]])
            ->pushStatus(404)]);
        $this->actingAs($gm);

        config(['services.openrouter.key' => null]);
        $this->postJson($url)->assertServiceUnavailable();
        Http::assertNothingSent();
        config(['services.openrouter.key' => 'fake-image-key']);

        foreach ([503, 429, 504, 502, 502, 503, 429] as $status) {
            $this->postJson($url)->assertStatus($status)->assertDontSee('Détail privé');
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_openrouter_failures_keep_the_real_status_and_redact_provider_details(): void
    {
        [$campaign, $gm] = $this->campaign();
        Log::spy();
        Http::fake([self::ENDPOINT => Http::sequence()
            ->push(['error' => [
                'code' => 400,
                'message' => 'Unsupported resolution for fake-image-key',
                'metadata' => ['raw' => 'Détail privé'],
            ]], 400)
            ->push(['error' => ['code' => '404', 'message' => 'No endpoints found']], 200)
            ->push(['error' => ['code' => 503, 'message' => 'Provider unavailable']], 503)]);

        $this->actingAs($gm)->postJson(route('campaigns.images.generate'))
            ->assertStatus(502)
            ->assertJsonPath('message', 'OpenRouter a rejeté la requête d’image. Vérifiez la qualité, la résolution et le ratio acceptés par le modèle. (HTTP 400)')
            ->assertDontSee('fake-image-key')
            ->assertDontSee('Unsupported resolution');
        $this->postJson(route('campaigns.content.images.generate', [$campaign, 'place']))
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'OpenRouter ne trouve aucun endpoint accessible pour ce modèle. Vérifiez le modèle configuré et les restrictions de fournisseur ou de confidentialité du compte. (HTTP 200, erreur 404)');
        $this->postJson(route('campaigns.content.images.generate', [$campaign, 'quest']))
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Le service d’images OpenRouter est temporairement indisponible. Réessayez plus tard. (HTTP 503)');

        foreach ([
            [400, 400, 'Unsupported resolution for [masqué]'],
            [200, 404, 'No endpoints found'],
            [503, 503, 'Provider unavailable'],
        ] as [$httpStatus, $code, $message]) {
            Log::shouldHaveReceived('warning')->with('Échec de la génération d’image OpenRouter', [
                'http_status' => $httpStatus,
                'error_code' => $code,
                'error_message' => $message,
            ])->once();
        }
        Http::assertSentCount(3);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_content_moderation_is_distinct_from_other_openrouter_failures(): void
    {
        [$campaign, $gm] = $this->campaign();
        $url = route('campaigns.content.images.generate', [$campaign, 'place']);
        $description = 'Un port sous la pluie';
        Http::fake([self::ENDPOINT => Http::sequence()
            ->push(['error' => ['message' => 'Black Forest Labs blocked this request through content moderation.']], 400)
            ->pushStatus(402)
            ->pushStatus(401)
            ->pushStatus(404)
            ->pushStatus(429)
            ->push(['data' => [['b64_json' => self::PNG]]])]);

        $this->actingAs($gm)->postJson($url, ['description' => $description])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Le fournisseur d’images a bloqué cette demande pour modération de contenu. Modifiez la description ou les indications artistiques avant de réessayer. (HTTP 400)');
        Http::assertSentCount(1);
        $this->assertSame([], Storage::disk('local')->allFiles());

        foreach ([
            [503, 'Le crédit OpenRouter est insuffisant'],
            [502, 'Vérifiez la clé et ses autorisations'],
            [503, 'OpenRouter ne trouve aucun endpoint accessible pour ce modèle'],
            [429, 'La limite de requêtes OpenRouter est atteinte'],
        ] as [$status, $message]) {
            $response = $this->postJson($url, ['description' => $description])->assertStatus($status);
            $this->assertStringContainsString($message, $response->json('message'));
        }

        $revised = 'Un port paisible à l’aube';
        $this->postJson($url, ['description' => $revised])->assertOk()->assertContent($this->png());
        Http::assertSent(fn (Request $request) => str_contains($request['prompt'], $revised));
    }

    public function test_replacing_a_published_quest_image_preserves_the_old_one_on_failure(): void
    {
        [$campaign, $gm, $player] = $this->campaign();
        Storage::disk('local')->put('quest-images/old.png', $this->png());
        $quest = $campaign->quests()->create([
            'title' => 'La cloche', 'status' => 'saved', 'image_path' => 'quest-images/old.png',
            'image_settings' => ['mode' => 'upload'],
        ]);
        $url = route('campaigns.quests.image.update', [$campaign, $quest]);
        $data = ['_method' => 'PUT', 'image_settings' => ['mode' => 'upload']];
        $this->actingAs($player)->post($url, [...$data, 'image_file' => $this->file()])->assertForbidden();
        $this->actingAs($gm)->post($url, [
            ...$data, 'image_file' => UploadedFile::fake()->createWithContent('invalid.txt', 'invalid'),
        ])->assertSessionHasErrorsIn('quest-'.$quest->id, 'image_file');
        Storage::disk('local')->assertExists('quest-images/old.png');

        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('local', $failingDisk);
        $this->post($url, [...$data, 'image_file' => $this->file()])
            ->assertSessionHasErrorsIn('quest-'.$quest->id, 'image_file');
        $this->assertSame('quest-images/old.png', $quest->fresh()?->image_path);
        Storage::set('local', $disk);
        Storage::disk('local')->assertExists('quest-images/old.png');

        $this->post($url, [...$data, 'image_file' => $this->file(), 'status' => 'proposed', 'title' => 'Autre titre'])->assertRedirect();
        $quest->refresh();
        $this->assertSame('saved', $quest->status);
        $this->assertSame('La cloche', $quest->title);
        Storage::disk('local')->assertMissing('quest-images/old.png');
        Storage::disk('local')->assertExists((string) $quest->image_path);
    }

    private function png(): string
    {
        return (string) base64_decode(self::PNG, true);
    }

    private function file(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('preview.png', $this->png());
    }

    /** @return array{Campaign, User, User} */
    private function campaign(): array
    {
        $gm = User::factory()->create();
        $player = User::factory()->create();
        $campaign = Campaign::create(['created_by' => $gm->id, 'name' => 'La Chronique', 'game_type' => 'Vampire : la Mascarade']);
        $campaign->members()->attach($gm, ['role' => CampaignRole::GameMaster->value]);
        $campaign->members()->attach($player, ['role' => CampaignRole::Player->value]);

        return [$campaign, $gm, $player];
    }
}
