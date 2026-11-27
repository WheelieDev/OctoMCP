<?php

namespace Tests\Feature;

use App\Octopus\Generated\Requests\Products\Products;
use App\Octopus\OctopusConnector;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;
use Tests\TestCase;

class OctopusConnectorTest extends TestCase
{
    public function test_it_authenticates_with_the_api_key_as_the_basic_auth_username(): void
    {
        Saloon::fake([Products::class => MockResponse::make(['results' => []])]);

        (new OctopusConnector('sk_live_key'))->products()->products();

        Saloon::assertSent(fn ($request, $response) => $response->getPendingRequest()->headers()->get('Authorization') === 'Basic '.base64_encode('sk_live_key:'));
    }

    public function test_without_a_key_it_sends_no_authentication(): void
    {
        Saloon::fake([Products::class => MockResponse::make(['results' => []])]);

        (new OctopusConnector)->products()->products();

        Saloon::assertSent(fn ($request, $response) => $response->getPendingRequest()->headers()->get('Authorization') === null);
    }

    public function test_generated_requests_keep_octopus_trailing_slashes(): void
    {
        Saloon::fake([Products::class => MockResponse::make(['results' => []])]);

        (new OctopusConnector)->products()->products();

        Saloon::assertSent(fn ($request, $response) => $response->getPendingRequest()->getUrl() === config('services.octopus.url').'/v1/products/');
    }
}
