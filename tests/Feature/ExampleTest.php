<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_see_the_landing_page(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('welcome'));
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('settings'))->assertRedirect(route('login'));
    }
}
