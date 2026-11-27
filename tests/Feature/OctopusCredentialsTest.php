<?php

namespace Tests\Feature;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OctopusCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_octopus_api_key_is_encrypted_at_rest(): void
    {
        $user = User::factory()->create(['octopus_api_key' => 'sk_live_example']);

        $stored = DB::table('users')->where('id', $user->id)->value('octopus_api_key');

        $this->assertNotSame('sk_live_example', $stored);
        $this->assertSame('sk_live_example', decrypt($stored, unserialize: false));
        $this->assertSame('sk_live_example', $user->fresh()->octopus_api_key);
    }

    public function test_the_octopus_api_key_is_never_serialised(): void
    {
        $user = User::factory()->create(['octopus_api_key' => 'sk_live_example']);

        $this->assertArrayNotHasKey('octopus_api_key', $user->toArray());
    }

    public function test_meter_details_are_encrypted_at_rest(): void
    {
        $meter = Meter::factory()->create([
            'point_number' => '1200012345678',
            'serial_number' => '21L1234567',
        ]);

        $stored = DB::table('meters')->where('id', $meter->id)->first();

        $this->assertNotSame('1200012345678', $stored->point_number);
        $this->assertNotSame('21L1234567', $stored->serial_number);
        $this->assertSame('1200012345678', $meter->fresh()->point_number);
        $this->assertSame('21L1234567', $meter->fresh()->serial_number);
    }

    public function test_a_user_can_have_an_electricity_and_a_gas_meter(): void
    {
        $user = User::factory()->create();
        Meter::factory()->for($user)->create();
        Meter::factory()->gas()->for($user)->create();

        $this->assertEqualsCanonicalizing(
            [Fuel::Electricity, Fuel::Gas],
            $user->meters->pluck('fuel')->all(),
        );
    }

    public function test_meters_are_deleted_with_their_user(): void
    {
        $meter = Meter::factory()->create();

        $meter->user->delete();

        $this->assertModelMissing($meter);
    }
}
