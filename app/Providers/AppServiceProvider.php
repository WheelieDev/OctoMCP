<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurePassport();
    }

    /**
     * MCP clients sign users in through Passport's authorization code flow
     * with PKCE, registering themselves through Laravel MCP (routes/ai.php).
     */
    private function configurePassport(): void
    {
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));

        Passport::authorizationView(function (array $parameters): Response {
            $client = $parameters['client'];
            $user = $parameters['user'];

            return Inertia::render('oauth/authorize', [
                'client' => [
                    'id' => (string) $client->id,
                    'name' => $client->name,
                ],
                'redirectHost' => self::hostOf($parameters['request']->query('redirect_uri', $client->redirect_uris[0] ?? '')),
                'scopes' => collect($parameters['scopes'])->map(fn ($scope) => $scope->description)->values(),
                'authToken' => $parameters['authToken'],
                'csrfToken' => csrf_token(),
                'hasConnectedOctopus' => $user->hasConnectedOctopus(),
            ])->toResponse($parameters['request']);
        });
    }

    /**
     * Where the user will be sent back to, so they can spot a client that is
     * not what it claims to be.
     */
    private static function hostOf(string $redirectUri): string
    {
        $parts = parse_url($redirectUri);

        if (! is_array($parts) || ! isset($parts['scheme'])) {
            return $redirectUri;
        }

        return isset($parts['host']) ? $parts['scheme'].'://'.$parts['host'] : $parts['scheme'].':';
    }
}
