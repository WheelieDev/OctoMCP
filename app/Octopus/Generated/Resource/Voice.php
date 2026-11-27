<?php

namespace App\Octopus\Generated\Resource;

use App\Octopus\Generated\Requests\Voice\TwilioEnqueueAudio;
use App\Octopus\Generated\Requests\Voice\VoiceAnnouncement;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class Voice extends BaseResource
{
    public function twilioEnqueueAudio(): Response
    {
        return $this->connector->send(new TwilioEnqueueAudio);
    }

    public function voiceAnnouncement(): Response
    {
        return $this->connector->send(new VoiceAnnouncement);
    }
}
