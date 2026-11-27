<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_can_be_indexed_and_shared(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta property="og:image" content="'.url('/og-image.png').'">', false);
    }

    public function test_private_pages_are_not_indexed(): void
    {
        $this->get(route('login'))->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->actingAs(User::factory()->create())
            ->get(route('setup.connect'))
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_robots_txt_points_at_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /settings')
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    public function test_the_sitemap_lists_the_public_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertSee('<loc>'.route('privacy').'</loc>', false);
    }
}
