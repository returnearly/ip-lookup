<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Exceptions;

use RuntimeException;

/**
 * Every configured provider was skipped or unavailable.
 */
final class IpLookupProvidersUnavailableException extends RuntimeException
{
    public function __construct(
        public readonly string $ip,
        public readonly int $status = 0,
    ) {
        parent::__construct("Unable to fetch IP info for [{$ip}]: every configured provider was unavailable (last status [{$status}]).", $status);
    }
}
