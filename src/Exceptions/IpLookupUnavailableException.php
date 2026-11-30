<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Exceptions;

use RuntimeException;

/**
 * The provider could not answer this lookup. The next configured provider
 * should be tried, and this provider should be skipped until the rate-limit
 * or outage window passes.
 */
final class IpLookupUnavailableException extends RuntimeException
{
    public function __construct(
        public readonly string $provider,
        public readonly string $ip,
        public readonly int $status = 0,
        public readonly int $retryAfterSeconds = 60,
    ) {
        parent::__construct("IP lookup [{$provider}] is unavailable for [{$ip}] (status {$status}).");
    }
}
