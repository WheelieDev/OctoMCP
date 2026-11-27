<?php

namespace Tests\Feature;

use App\Enums\Fuel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Client;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_privacy_page_is_public(): void
    {
        $this->get(route('privacy'))->assertOk()->assertInertia(fn ($page) => $page->component('privacy'));
    }

    public function test_deleting_an_account_removes_its_meters_and_assistant_access(): void
    {
        $user = User::factory()->create([
            'octopus_api_key' => 'sk_live_key',
            'octopus_account_number' => 'A-1234ABCD',
        ]);
        $user->meters()->create([
            'fuel' => Fuel::Electricity,
            'point_number' => '1234567890123',
            'serial_number' => 'METER1',
            'is_export' => false,
        ]);
        $client = Client::factory()->create();
        DB::table('oauth_access_tokens')->insert([
            'id' => 'access-token', 'user_id' => $user->id, 'client_id' => $client->id,
            'scopes' => '[]', 'revoked' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('oauth_refresh_tokens')->insert([
            'id' => 'refresh-token', 'access_token_id' => 'access-token', 'revoked' => false,
        ]);

        $this->actingAs($user)
            ->delete(route('account.destroy'), ['password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertDatabaseCount('meters', 0);
        $this->assertDatabaseCount('oauth_access_tokens', 0);
        $this->assertDatabaseCount('oauth_refresh_tokens', 0);
    }

    public function test_an_account_is_not_deleted_without_the_right_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('account.destroy'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    }
}
