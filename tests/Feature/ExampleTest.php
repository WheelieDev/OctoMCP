<?php

namespace Tests\Feature;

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
}
