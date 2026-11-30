<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup;

/**
 * Normalized IP intelligence from any provider.
 *
 * Threat flags stay null when that provider cannot answer them. False means
 * the provider reported the address is not in that category.
 */
final readonly class IpLookupData
{
    public function __construct(
        public string $provider,
        public string $status,
        public ?string $continentCode,
        public ?string $countryCode,
        public ?string $regionCode,
        public ?string $city,
        public ?string $district,
        public ?float $latitude,
        public ?float $longitude,
        public ?string $timezone,
        public ?string $as,
        public ?string $asName,
        public ?string $isp,
        public ?string $org,
        public ?string $reverse,
        public ?bool $mobile,
        public ?bool $proxy,
        public ?bool $vpn,
        public ?bool $tor,
        public ?bool $hosting,
        public ?bool $abuser,
        public ?string $vpnService,
        public ?string $query,
        public ?int $cooldownSeconds,
    ) {}
}
