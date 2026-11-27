<?php

namespace App\Octopus\Generated\Requests\Voice;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Twilio Enqueue Audio
 */
class TwilioEnqueueAudio extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function resolveEndpoint(): string
    {
        return '/v1/voice/twilio/enqueue-audio/';
    }

    public function __construct() {}
}
