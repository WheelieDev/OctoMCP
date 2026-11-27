<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The OAuth flow an MCP client such as Claude follows to connect: discovery,
 * dynamic client registration, consent, then the code exchange with PKCE.
 */
class McpOAuthTest extends TestCase
{
    use RefreshDatabase;

    private const REDIRECT_URI = 'https://claude.ai/api/mcp/auth_callback';

    protected function setUp(): void
    {
        parent::setUp();

        if (! file_exists(storage_path('oauth-private.key'))) {
            Artisan::call('passport:keys', ['--no-interaction' => true]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function initializeRequest(): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => (object) [],
                'clientInfo' => ['name' => 'test-client', 'version' => '1.0'],
            ],
        ];
    }

    private function registerClient(): string
    {
        return $this->postJson('/oauth/register', [
            'client_name' => 'Claude',
            'redirect_uris' => [self::REDIRECT_URI],
        ])->assertCreated()->json('client_id');
    }

    public function test_the_mcp_endpoint_points_unauthenticated_clients_at_the_oauth_metadata(): void
    {
        $response = $this->postJson('/mcp', $this->initializeRequest(), ['Accept' => 'application/json, text/event-stream']);

        $response->assertUnauthorized();
        $this->assertStringContainsString(
            'resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"',
            $response->headers->get('WWW-Authenticate'),
        );
    }

    public function test_discovery_describes_passport_as_the_authorization_server(): void
    {
        $this->getJson('/.well-known/oauth-protected-resource/mcp')
            ->assertOk()
            ->assertJson(['resource' => url('/mcp'), 'authorization_servers' => [url('/')]]);

        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJson([
                'authorization_endpoint' => url('/oauth/authorize'),
                'token_endpoint' => url('/oauth/token'),
                'registration_endpoint' => url('/oauth/register'),
                'code_challenge_methods_supported' => ['S256'],
            ]);
    }

    public function test_an_mcp_client_can_connect_on_behalf_of_a_user(): void
    {
        $user = User::factory()->create([
            'octopus_api_key' => 'sk_live_key',
            'octopus_account_number' => 'A-1234ABCD',
        ]);
        $clientId = $this->registerClient();

        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $state = Str::random(16);

        $authorize = $this->actingAs($user)->get('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]));

        $authorize->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertInertia(fn (Assert $page) => $page
                ->component('oauth/authorize')
                ->where('client.name', 'Claude')
                ->where('redirectHost', 'https://claude.ai')
                ->where('hasConnectedOctopus', true));

        $approve = $this->post('/oauth/authorize', [
            'client_id' => $clientId,
            'auth_token' => $authorize->viewData('page')['props']['authToken'],
        ]);

        $approve->assertRedirect();
        parse_str(parse_url($approve->headers->get('Location'), PHP_URL_QUERY), $callback);
        $this->assertStringStartsWith(self::REDIRECT_URI, $approve->headers->get('Location'));
        $this->assertSame($state, $callback['state']);

        $token = $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'code_verifier' => $verifier,
            'code' => $callback['code'],
        ])->assertOk()->assertJsonStructure(['access_token', 'refresh_token', 'expires_in']);

        $this->assertLessThanOrEqual(3600, $token->json('expires_in'));

        $this->app['auth']->forgetGuards();

        $this->withToken($token->json('access_token'))
            ->postJson('/mcp', $this->initializeRequest(), ['Accept' => 'application/json, text/event-stream'])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'EnergyMCP');
    }

    public function test_the_code_cannot_be_exchanged_without_the_pkce_verifier(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        $verifier = Str::random(64);

        $authorize = $this->actingAs($user)->get('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => 'state',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]));

        $approve = $this->post('/oauth/authorize', [
            'client_id' => $clientId,
            'auth_token' => $authorize->viewData('page')['props']['authToken'],
        ]);
        parse_str(parse_url($approve->headers->get('Location'), PHP_URL_QUERY), $callback);

        $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'code_verifier' => Str::random(64),
            'code' => $callback['code'],
        ])->assertStatus(400);
    }

    public function test_guests_are_asked_to_log_in_before_consenting(): void
    {
        $clientId = $this->registerClient();

        $this->get('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => 'state',
            'code_challenge' => str_repeat('a', 43),
            'code_challenge_method' => 'S256',
        ]))->assertRedirect(route('login'));
    }

    public function test_denying_sends_the_user_back_with_an_error(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();

        $authorize = $this->actingAs($user)->get('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => 'state',
            'code_challenge' => str_repeat('a', 43),
            'code_challenge_method' => 'S256',
        ]));

        $deny = $this->delete('/oauth/authorize', [
            'client_id' => $clientId,
            'auth_token' => $authorize->viewData('page')['props']['authToken'],
        ]);

        $this->assertStringContainsString('error=access_denied', $deny->headers->get('Location'));
    }
}
