<?php

namespace Tests\Feature;

use App\Enums\CampaignRole;
use App\Models\AiCall;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AiUsageTest extends TestCase
{
    use RefreshDatabase;

    private const TEXT = '*/chat/completions';

    private const IMAGE = '*/images';

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aAhsAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.openrouter.key' => 'fake-never-billed',
            'services.openrouter.model' => 'test/text',
            'services.openrouter.image_model' => 'test/image',
            'services.openrouter.image_quality' => 'low',
            'services.openrouter.image_resolution' => '1K',
            'inertia.ssr.enabled' => false,
        ]);
        Http::preventStrayRequests();
        $this->travelTo(now('UTC')->setDate(2027, 1, 15)->setTime(12, 0));
    }

    public function test_text_and_image_attempts_record_measurements_without_persisting_the_prompt(): void
    {
        [$user, $campaign] = $this->campaign();
        Http::fake([
            self::TEXT => Http::response($this->placeResponse(['prompt_tokens' => 24, 'completion_tokens' => 0, 'cost' => 0])),
            self::IMAGE => Http::response([
                'data' => [['b64_json' => self::PNG]],
                'usage' => ['cost' => '0.012345678901', 'input_tokens' => 7],
            ]),
        ]);

        $this->actingAs($user)->postJson(route('campaigns.places.generate', $campaign), ['idea' => 'Un secret privé'])->assertOk();
        $this->postJson(route('campaigns.content.images.generate', [$campaign, 'place']), ['scene' => 'Autre secret'])->assertOk();

        [$text, $image] = AiCall::query()->orderBy('id')->get()->all();
        $this->assertSame([$user->id, $campaign->id, 'place', 'OpenRouter', 'test/text', 'succeeded'], [
            $text->user_id, $text->campaign_id, $text->kind, $text->provider, $text->model, $text->status,
        ]);
        $this->assertSame(24, $text->input_tokens);
        $this->assertSame(0, $text->output_tokens);
        $this->assertSame('0.000000000000', $text->cost);
        $this->assertSame('USD', $text->currency);
        $this->assertGreaterThanOrEqual(0, $text->duration_ms);
        $this->assertSame('image_place', $image->kind);
        $this->assertSame('0.012345678901', $image->cost);
        $this->assertSame(7, $image->input_tokens);
        $this->assertNull($image->output_tokens);
        $this->assertStringNotContainsString('secret', $text->toJson().$image->toJson());
        $this->assertStringNotContainsString('fake-never-billed', $text->toJson().$image->toJson());
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'month' => '2027-01-01', 'used' => 28]);
    }

    public function test_provider_failure_releases_credits_even_when_a_cost_was_reported(): void
    {
        [$user, $campaign] = $this->campaign();
        Http::fake([self::TEXT => Http::sequence()
            ->push(['error' => ['code' => 503, 'message' => 'Détail confidentiel'], 'usage' => ['cost' => 0.02]], 503)
            ->push($this->placeResponse())]);
        $this->actingAs($user)->postJson(route('campaigns.places.generate', $campaign))->assertServiceUnavailable();
        $failed = AiCall::query()->sole();
        $this->assertSame('failed', $failed->status);
        $this->assertSame('provider_unavailable', $failed->error_category);
        $this->assertSame('0.020000000000', $failed->cost);
        $this->assertNull($failed->input_tokens);
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'used' => 0]);

        $this->postJson(route('campaigns.places.generate', $campaign))->assertOk();
        $success = AiCall::query()->where('status', 'succeeded')->sole();
        $this->assertNull($success->cost);
        $this->assertNull($success->output_tokens);
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'used' => 3]);
    }

    public function test_an_overlapping_generation_cannot_spend_an_existing_reservation(): void
    {
        [$user, $campaign] = $this->campaign();
        config(['ai-credits.quotas.bronze' => 3]);
        $url = route('campaigns.places.generate', $campaign);
        $calls = 0;
        Http::fake([self::TEXT => function () use ($url, &$calls) {
            $this->assertSame(1, ++$calls);
            $this->assertSame('pending', AiCall::query()->sole()->status);
            $this->postJson($url)->assertStatus(429)
                ->assertJsonPath('message', 'Crédits IA insuffisants pour cette génération. Vous pouvez continuer en mode manuel.');

            return Http::response($this->placeResponse());
        }]);

        $this->actingAs($user)->postJson($url)->assertOk();
        $this->postJson($url)->assertStatus(429);
        $this->postJson(route('campaigns.content.images.generate', [$campaign, 'place']))->assertStatus(429);
        Http::assertSentCount(1);
        $this->assertSame('succeeded', AiCall::query()->sole()->status);
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'used' => 3]);
        $this->post(route('campaigns.places.store', $campaign), ['name' => 'Lieu manuel'])->assertRedirect();
        $this->assertDatabaseCount('ai_calls', 1);
    }

    public function test_administration_aggregates_filtered_costs_and_applies_plan_changes_without_resetting_usage(): void
    {
        [$user, $campaign] = $this->campaign();
        [$other, $otherCampaign] = $this->campaign();
        $admin = User::factory()->create(['is_admin' => true]);
        $patch = route('administration.users.ai-plan', $user);
        Http::fake([self::TEXT => Http::sequence()
            ->push($this->placeResponse(['cost' => 0.01, 'prompt_tokens' => 10]))
            ->push($this->placeResponse(['cost' => 0.02, 'completion_tokens' => 4]))
            ->push($this->placeResponse(['cost' => 0.50]))]);

        $this->actingAs($user)->postJson(route('campaigns.places.generate', $campaign))->assertOk();
        $this->patchJson($patch, ['plan' => 'or'])->assertForbidden();
        $this->travel(1)->days();
        $this->actingAs($other)->postJson(route('campaigns.places.generate', $otherCampaign))->assertOk();
        config(['services.openrouter.model' => 'test/other']);
        $this->postJson(route('campaigns.places.generate', $otherCampaign))->assertOk();

        $this->actingAs($admin)->get(route('administration.index', ['from' => '2027-01-15', 'to' => '2027-01-16', 'model' => 'test/text']))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('totals.calls', 2)
            ->where('totals.known_cost', fn ($cost) => (float) $cost === 0.03)
            ->where('totals.input_tokens', 10)
            ->where('totals.output_tokens', 4)
            ->where('totals.unknown_input_tokens', 1)
            ->where('byDay.data.0.day', '2027-01-16')
            ->where('byDay.data.0.known_cost', fn ($cost) => (float) $cost === 0.02)
            ->where('byUser.data.0.user_id', $other->id)
            ->has('history.data', 2));
        $this->get(route('administration.index', ['from' => '2027-01-15', 'to' => '2027-01-15', 'model' => 'test/text']))
            ->assertInertia(fn (Assert $page) => $page->where('totals.calls', 1)->where('byUser.data.0.user_id', $user->id));
        $this->patch($patch, ['plan' => 'or'])->assertRedirect();
        $this->assertSame('or', $user->fresh()->ai_plan);
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'used' => 3]);
        $this->assertDatabaseHas('ai_plan_changes', ['user_id' => $user->id, 'administrator_id' => $admin->id, 'from_plan' => 'bronze', 'to_plan' => 'or']);
        $this->patch($patch, ['plan' => 'or'])->assertRedirect();
        $this->assertDatabaseCount('ai_plan_changes', 1);
    }

    public function test_a_new_utc_month_does_not_carry_over_consumption(): void
    {
        [$user, $campaign] = $this->campaign();
        config(['ai-credits.quotas.bronze' => 3]);
        Http::fake([self::TEXT => Http::response($this->placeResponse())]);
        $url = route('campaigns.places.generate', $campaign);
        $this->actingAs($user)->postJson($url)->assertOk();
        $this->postJson($url)->assertStatus(429);
        $this->travelTo(now('UTC')->addMonth()->startOfMonth());
        $this->postJson($url)->assertOk();
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'month' => '2027-01-01', 'used' => 3]);
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'month' => '2027-02-01', 'used' => 3]);
        Http::assertSentCount(2);
    }

    /**
     * @param  array<string, int|float|string>|null  $usage
     * @return array<string, mixed>
     */
    private function placeResponse(?array $usage = null): array
    {
        return [
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'name' => 'La Tour', 'type' => 'building', 'summary' => 'Tour isolée', 'description' => 'Une tour de pierre.',
            ], JSON_THROW_ON_ERROR)]]],
            ...($usage === null ? [] : ['usage' => $usage]),
        ];
    }

    /** @return array{User, Campaign} */
    private function campaign(): array
    {
        $user = User::factory()->create();
        $campaign = Campaign::create(['name' => 'Les Archives', 'created_by' => $user->id]);
        $campaign->members()->attach($user, ['role' => CampaignRole::GameMaster->value]);

        return [$user, $campaign];
    }
}
