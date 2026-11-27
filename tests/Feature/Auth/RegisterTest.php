<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\NewUserSignedUp;
use App\Notifications\WelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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

    public function test_new_users_are_sent_a_welcome_email_linking_to_setup(): void
    {
        Notification::fake();
        $this->withoutDefer();

        $this->post(route('register.store'), [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ]);

        $user = User::firstWhere('email', 'ada@example.com');

        Notification::assertSentTo($user, WelcomeNotification::class, function (WelcomeNotification $notification) use ($user) {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Welcome to OctoMCP' && $mail->actionUrl === route('setup.connect');
        });
    }

    public function test_the_first_user_is_told_about_new_sign_ups(): void
    {
        Notification::fake();
        $this->withoutDefer();
        $owner = User::factory()->create();
        User::factory()->create();

        $this->post(route('register.store'), [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ]);

        Notification::assertSentTo(
            $owner,
            NewUserSignedUp::class,
            fn (NewUserSignedUp $notification) => $notification->user->email === 'ada@example.com'
                && str_contains($notification->toMail($owner)->subject, 'Ada'),
        );
        Notification::assertSentTimes(NewUserSignedUp::class, 1);
    }

    public function test_the_very_first_user_is_not_told_about_their_own_sign_up(): void
    {
        Notification::fake();
        $this->withoutDefer();

        $this->post(route('register.store'), [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ]);

        Notification::assertNotSentTo(User::firstWhere('email', 'ada@example.com'), NewUserSignedUp::class);
        Notification::assertSentTimes(WelcomeNotification::class, 1);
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
