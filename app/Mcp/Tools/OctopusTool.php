<?php

namespace App\Mcp\Tools;

use App\Energy\EnergyAccount;
use App\Energy\EnergyException;
use App\Octopus\GraphQL\GraphQLError;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\Request\Statuses\ForbiddenException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;

/**
 * A tool that reads the signed-in user's Octopus data. Problems with their
 * account or with Octopus come back as tool errors written for the user.
 */
abstract class OctopusTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        try {
            return $this->respond($request, EnergyAccount::for($request->user()));
        } catch (EnergyException $exception) {
            return Response::error($exception->getMessage());
        } catch (UnauthorizedException|ForbiddenException) {
            return Response::error(self::rejectedApiKey());
        } catch (GraphQLError $error) {
            return Response::error(match (true) {
                $error->isRejectedApiKey() => self::rejectedApiKey(),
                $error->isRateLimited() => 'Octopus is limiting how often this can be fetched. Wait a minute and try again.',
                default => 'Octopus could not provide that just now. Try again in a moment.',
            });
        } catch (RequestException|FatalRequestException) {
            return Response::error('Octopus could not be reached just now. Try again in a moment.');
        }
    }

    private static function rejectedApiKey(): string
    {
        return 'Octopus rejected the saved API key. Update it at '.route('setup.connect').' and try again.';
    }

    abstract protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory;

    protected static function optionalInt(Request $request, string $key): ?int
    {
        $value = $request->get($key);

        return $value === null || $value === '' ? null : (int) $value;
    }
}
