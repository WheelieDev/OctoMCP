<?php

namespace Tests\Feature;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private const MPAN = '1200012345678';

    private const MPRN = '1234567890';

    public function test_the_settings_page_shows_meters_but_never_the_api_key(): void
    {
        $user = User::factory()->create(['octopus_api_key' => 'sk_live_secret']);
        Meter::factory()->for($user)->create(['point_number' => self::MPAN, 'serial_number' => '21L1234567']);

        $response = $this->actingAs($user)->get(route('settings'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('settings')
            ->where('hasApiKey', true)
            ->where('meters.0', ['fuel' => 'electricity', 'point_number' => self::MPAN, 'serial_number' => '21L1234567']));

        $this->assertStringNotContainsString('sk_live_secret', $response->getContent());
    }

    public function test_a_user_can_save_their_api_key_and_meters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), [
            'octopus_api_key' => ' sk_live_new ',
            'meters' => [
                ['fuel' => 'electricity', 'point_number' => self::MPAN, 'serial_number' => '21L1234567'],
                ['fuel' => 'gas', 'point_number' => self::MPRN, 'serial_number' => 'E6S12345678'],
            ],
        ])->assertRedirect(route('settings'))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('sk_live_new', $user->octopus_api_key);
        $this->assertEqualsCanonicalizing([Fuel::Electricity, Fuel::Gas], $user->meters->pluck('fuel')->all());
    }

    public function test_leaving_the_api_key_blank_keeps_the_saved_one(): void
    {
        $user = User::factory()->create(['octopus_api_key' => 'sk_live_existing']);

        $this->actingAs($user)->put(route('settings.update'), [
            'octopus_api_key' => '',
            'meters' => [],
        ])->assertSessionHasNoErrors();

        $this->assertSame('sk_live_existing', $user->fresh()->octopus_api_key);
    }

    public function test_saving_replaces_the_existing_meters(): void
    {
        $user = User::factory()->create();
        Meter::factory()->for($user)->count(2)->create();

        $this->actingAs($user)->put(route('settings.update'), [
            'meters' => [['fuel' => 'gas', 'point_number' => self::MPRN, 'serial_number' => 'E6S12345678']],
        ])->assertSessionHasNoErrors();

        $this->assertSame([self::MPRN], $user->meters()->get()->pluck('point_number')->all());
    }

    public function test_meter_point_numbers_must_match_the_fuel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), [
            'meters' => [
                ['fuel' => 'electricity', 'point_number' => self::MPRN, 'serial_number' => 'A'],
                ['fuel' => 'gas', 'point_number' => self::MPAN, 'serial_number' => 'B'],
                ['fuel' => 'gas', 'point_number' => '12-34', 'serial_number' => 'C'],
            ],
        ])->assertSessionHasErrors(['meters.0.point_number', 'meters.1.point_number', 'meters.2.point_number']);

        $this->assertSame(0, $user->meters()->count());
    }

    public function test_users_only_ever_change_their_own_meters(): void
    {
        $someoneElse = Meter::factory()->create();

        $this->actingAs(User::factory()->create())->put(route('settings.update'), ['meters' => []]);

        $this->assertModelExists($someoneElse);
    }
}
