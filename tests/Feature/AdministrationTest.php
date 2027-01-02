<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_administration_requires_a_global_administrator(): void
    {
        $this->get(route('administration.index'))->assertRedirect(route('login'));
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('administration.index'))->assertForbidden();

        $administrator = User::factory()->create(['is_admin' => true]);
        $this->actingAs($administrator)->get(route('administration.index'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Administration/Index')->where('administratorsCount', 1));
    }

    public function test_a_user_cannot_elevate_their_role_by_editing_their_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => true,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->is_admin);
    }
}
