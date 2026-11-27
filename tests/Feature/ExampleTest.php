<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_goes_to_settings(): void
    {
        $this->get('/')->assertRedirect(route('settings'));
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('settings'))->assertRedirect(route('login'));
    }

    public function test_after_logging_in_from_the_home_page_users_land_on_settings(): void
    {
        $user = User::factory()->create();

        $this->get('/');
        $this->get(route('settings'));

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('settings'));
    }
}
