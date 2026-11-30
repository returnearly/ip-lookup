<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Contracts;

use ReturnEarly\IpLookup\Exceptions\IpLookupRejectedException;
use ReturnEarly\IpLookup\Exceptions\IpLookupUnavailableException;
use ReturnEarly\IpLookup\IpLookupData;

interface IpLookupDriver
{
    public function name(): string;

    public function configured(): bool;

    /**
     * @throws IpLookupUnavailableException
     * @throws IpLookupRejectedException
     */
    public function lookup(string $ip): IpLookupData;
}
