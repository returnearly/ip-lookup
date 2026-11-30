<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Exceptions;

use RuntimeException;

/**
 * The address itself is invalid. Another provider will not have a better answer.
 */
final class IpLookupRejectedException extends RuntimeException
{
    public function __construct(
        public readonly string $provider,
        public readonly string $ip,
    ) {
        parent::__construct("IP lookup [{$provider}] rejected [{$ip}].");
    }
}
