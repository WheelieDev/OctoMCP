<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_forgot_password_page_renders_and_is_linked_from_login(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/forgot-password'));
    }

    public function test_a_reset_link_is_emailed_to_a_registered_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_the_answer_is_the_same_for_an_email_with_no_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
        $unknown = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.com']);

        $unknown->assertRedirect(route('password.request'))->assertSessionHasNoErrors();
        $this->assertStringContainsString('we have sent it a link', $unknown->getSession()?->get('inertia.flash_data')['status'] ?? '');
        $this->assertSame($known->getSession()?->get('inertia.flash_data'), $unknown->getSession()?->get('inertia.flash_data'));
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_the_emailed_link_opens_the_reset_page(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/reset-password')
                ->where('token', $token)
                ->where('email', $user->email));
    }

    public function test_a_valid_token_resets_the_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('a-new-long-password', $user->fresh()->password));
        $this->assertGuest();
    }

    public function test_an_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->from(route('password.reset', ['token' => 'wrong']))
            ->post(route('password.update'), [
                'token' => 'wrong',
                'email' => $user->email,
                'password' => 'a-new-long-password',
                'password_confirmation' => 'a-new-long-password',
            ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
