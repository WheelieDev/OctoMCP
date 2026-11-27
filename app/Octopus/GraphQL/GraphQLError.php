<?php

namespace App\Octopus\GraphQL;

use RuntimeException;

/**
 * Octopus answered a GraphQL request with errors. Kraken sends these with an
 * HTTP 200, so they are told apart by their code, such as KT-GB-4050.
 */
class GraphQLError extends RuntimeException
{
    /**
     * Codes Kraken gives when the token is missing or expired. KT-CT-1111
     * (Unauthorized) is left out: it means the key may not run that query.
     */
    private const EXPIRED_TOKEN_CODES = ['KT-CT-1112', 'KT-CT-1124'];

    /** Codes obtainKrakenToken gives for an API key it will not accept. */
    private const REJECTED_KEY_CODES = ['KT-CT-1134', 'KT-CT-1135', 'KT-CT-1139', 'KT-CT-11334'];

    public function __construct(public readonly ?string $errorCode, string $message)
    {
        parent::__construct($errorCode === null ? $message : "{$errorCode}: {$message}");
    }

    /**
     * @param  array<int, array<string, mixed>>  $errors
     */
    public static function fromErrors(array $errors): self
    {
        $first = $errors[0] ?? [];

        return new self($first['extensions']['errorCode'] ?? null, (string) ($first['message'] ?? 'Unknown GraphQL error'));
    }

    public function isExpiredToken(): bool
    {
        return in_array($this->errorCode, self::EXPIRED_TOKEN_CODES, true);
    }

    public function isRateLimited(): bool
    {
        return in_array($this->errorCode, ['KT-GB-4042'], true);
    }

    public function isRejectedApiKey(): bool
    {
        return in_array($this->errorCode, self::REJECTED_KEY_CODES, true);
    }
}
