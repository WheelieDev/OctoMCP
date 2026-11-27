<?php

namespace App\Octopus\Generated\Requests\Voice;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Voice Announcement
 *
 * Return TwiML that speaks a translated message to the caller.
 *
 * Query parameters:
 *
 * -
 * ``translation_key``: required if ``announcement`` is not provided — the FTL message identifier to
 * translate.
 * - ``announcement``: required if ``translation_key`` is not provided — the message to
 * speak to the caller.
 * - ``language_code``: optional — BCP-47 / Django language code to use for
 *
 * the translation and Twilio TTS voice. Defaults to the client's configured
 *   language when omitted.
 * -
 * ``configured_audio_purpose``: optional — play the recording configured for this
 *   purpose instead
 * of speaking. Only ``CALLBACK_ANNOUNCEMENT`` is served. Falls back
 *   to the spoken message if the
 * recording cannot be played.
 * - ``hang_up``: optional — set to exactly ``true`` to end the call once
 * the
 *   message has been spoken.
 */
class VoiceAnnouncement extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/v1/voice/twilio/voice-announcement/';
    }

    public function __construct() {}
}
