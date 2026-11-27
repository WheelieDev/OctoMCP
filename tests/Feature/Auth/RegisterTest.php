<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_register_page_renders(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/register'));
    }

    public function test_a_new_user_can_register_and_starts_setup(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertRedirect(route('setup.connect'));

        $user = User::firstWhere('email', 'ada@example.com');
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_email_can_only_be_registered_once(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_the_password_must_be_confirmed(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'something-else',
        ])->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_logged_in_users_cannot_register_again(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect();
    }
}
