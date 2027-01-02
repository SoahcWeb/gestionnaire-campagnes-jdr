<?php

namespace Tests\Feature;

use App\Models\AiCall;
use App\Models\User;
use App\Services\AiCredits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AiDemoAndEconomicsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false, 'services.openrouter.key' => '']);
        Http::preventStrayRequests();
        Http::fake();
        $this->travelTo(now('UTC')->setDate(2027, 1, 15)->setTime(12, 0));
    }

    public function test_four_admin_demo_scenarios_never_call_the_provider_or_reserve_credits(): void
    {
        $this->app->detectEnvironment(fn () => 'demo');
        config(['ai-operations.demo_enabled' => true, 'app.debug' => true]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->withSession(['_token' => 'demo-csrf-token'])
            ->withHeader('X-CSRF-TOKEN', 'demo-csrf-token');

        foreach ([
            'timeout' => [504, 'délai de génération'],
            'unavailable' => [503, 'temporairement indisponible'],
            'credits' => [429, 'crédits IA sont épuisés'],
            'invalid' => [502, 'réponse IA reçue est inexploitable'],
        ] as $scenario => [$status, $message]) {
            $this->put(route('administration.ai-demo'), ['scenario' => $scenario])->assertRedirect();
            $text = $this->postJson(route('campaigns.generate'), [
                'game_type' => 'Dungeons & Dragons 5e', 'idea' => 'Saisie privée',
            ])->assertStatus($status)->assertJsonMissingPath('trace')->assertDontSee('Saisie privée');
            $this->assertStringContainsString($message, $text->json('message'));
            $this->postJson(route('campaigns.images.generate'), ['name' => 'Saisie privée'])
                ->assertStatus($status)->assertJsonMissingPath('trace');
        }

        $this->post(route('campaigns.store'), ['name' => 'Campagne manuelle', 'game_type' => 'Dungeons & Dragons 5e'])
            ->assertRedirect();
        $this->assertDatabaseHas('campaigns', ['name' => 'Campagne manuelle']);
        $this->assertDatabaseCount('ai_calls', 0);
        $this->assertDatabaseCount('ai_credit_months', 0);
        Http::assertNothingSent();
    }

    public function test_demo_requires_environment_flag_and_admin_and_fails_closed(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        config(['ai-operations.demo_enabled' => true]);
        $this->actingAs($admin)->putJson(route('administration.ai-demo'), ['scenario' => 'timeout'])->assertNotFound();

        $this->app->detectEnvironment(fn () => 'demo');
        $this->withSession(['_token' => 'demo-csrf-token'])->withHeader('X-CSRF-TOKEN', 'demo-csrf-token');
        config(['ai-operations.demo_enabled' => false]);
        $this->putJson(route('administration.ai-demo'), ['scenario' => 'timeout'])->assertNotFound();
        $this->postJson(route('campaigns.images.generate'))->assertServiceUnavailable();

        config(['ai-operations.demo_enabled' => true]);
        $this->putJson(route('administration.ai-demo'), ['scenario' => 'unknown'])->assertUnprocessable();
        $this->postJson(route('campaigns.images.generate'))->assertServiceUnavailable();
        $this->put(route('administration.ai-demo'), ['scenario' => 'timeout'])->assertRedirect();
        $this->put(route('administration.ai-demo'), ['scenario' => null])->assertRedirect();
        $this->postJson(route('campaigns.images.generate'))->assertServiceUnavailable();

        $this->actingAs(User::factory()->create())->withSession(['ai_demo_scenario' => 'timeout']);
        $this->putJson(route('administration.ai-demo'), ['scenario' => 'invalid'])->assertForbidden();
        $this->postJson(route('campaigns.images.generate'))->assertServiceUnavailable();
        Http::assertNothingSent();
        $this->assertDatabaseCount('ai_calls', 0);
    }

    public function test_economics_projects_full_quota_only_from_measured_real_costs_and_configured_conversion(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        config(['ai-operations.usd_to_eur' => 0.8]);
        foreach ([0.01, 0.02, 0.03] as $cost) {
            $this->record($admin, $cost);
        }
        $this->record($admin, 0.03, ['status' => 'failed']);
        $this->record($admin, 999, ['provider' => 'Simulation']);
        $this->record($admin, 999, ['started_at' => now()->subMonth()]);
        $this->record($admin, null, ['status' => 'failed', 'error_category' => 'interrupted_before_dispatch']);

        $url = route('administration.index', ['from' => '2027-01-15', 'to' => '2027-01-15']);
        $this->actingAs($admin)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('economics.by_kind.0.measured', 4)
            ->where('economics.by_kind.0.average_usd', fn ($value) => abs((float) $value - 0.0225) < 1E-9)
            ->where('economics.measured_successes', 3)
            ->where('economics.plans.1.cost_usd', fn ($value) => abs((float) $value - 6) < 1E-9)
            ->where('economics.plans.1.cost_eur', fn ($value) => abs((float) $value - 4.8) < 1E-9)
            ->where('economics.plans.1.margin_eur', fn ($value) => abs((float) $value - 2.19) < 1E-9)
            ->where('economics.plans.0.margin_eur', null));

        config(['ai-operations.usd_to_eur' => null]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('economics.usd_to_eur', null)
            ->where('economics.plans.1.cost_usd', fn ($value) => abs((float) $value - 6) < 1E-9)
            ->where('economics.plans.1.margin_eur', null));

        $this->record($admin, null, ['kind' => 'image_place']);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('economics.by_kind.0.measured', 0)
            ->where('economics.by_kind.0.average_usd', null)
            ->where('economics.unknown_costs', 1)
            ->where('economics.plans.1.cost_usd', null));
    }

    public function test_reconciliation_releases_unsent_reservations_and_requires_explicit_review_after_dispatch(): void
    {
        $user = User::factory()->create();
        $credits = app(AiCredits::class);
        $unsent = $credits->reserve($user->id, null, 'place', 'test/text', 'place');
        $sent = $credits->reserve($user->id, null, 'place', 'test/text', 'place');
        $kept = $credits->reserve($user->id, null, 'place', 'test/text', 'place');
        $this->assertTrue($credits->markDispatched($sent));
        $this->assertTrue($credits->markDispatched($kept));
        $this->assertFalse($credits->markDispatched($kept));
        $this->assertFalse($credits->reconcileDispatched($sent, true));
        $this->assertSame(0, $credits->releaseUnsent());

        $this->travel(11)->minutes();
        $this->assertSame(1, $credits->releaseUnsent());
        $this->assertSame(0, $credits->releaseUnsent());
        $this->assertFalse($credits->markDispatched($unsent));
        $this->assertSame('interrupted_before_dispatch', $unsent->fresh()->error_category);
        $this->assertSame('pending', $sent->fresh()->status);
        $this->assertTrue($credits->reconcileDispatched($sent, true));
        $this->assertFalse($credits->reconcileDispatched($sent, true));
        $this->assertTrue($credits->reconcileDispatched($kept, false));
        $credits->settle($kept, ['cost' => '0.5'], 'provider_error');
        $this->assertSame('reconciled', $kept->fresh()->status);
        $this->assertNull($kept->fresh()->cost);
        $this->assertDatabaseHas('ai_credit_months', ['user_id' => $user->id, 'used' => 3]);
        Http::assertNothingSent();
    }

    /** @param array<string, mixed> $overrides */
    private function record(User $user, ?float $cost, array $overrides = []): void
    {
        AiCall::query()->create([
            'user_id' => $user->id, 'kind' => 'place', 'provider' => 'OpenRouter', 'model' => 'test/text',
            'started_at' => now(), 'cost' => $cost, 'currency' => 'USD', 'status' => 'succeeded',
            'credits' => 3, 'credit_month' => AiCredits::month(), ...$overrides,
        ]);
    }
}
