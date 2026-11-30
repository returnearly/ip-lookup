<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

/**
 * ipwho.is. The free endpoint needs no key and is the last fallback.
 */
final readonly class IpWhoIsDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ipwhois';
    }

    public function configured(): bool
    {
        return true;
    }

    protected function send(string $ip): Response
    {
        return $this->client()->get('https://ipwho.is/'.$this->pathIp($ip));
    }

    protected function isRejected(array $payload): bool
    {
        if (($payload['success'] ?? true) !== false) {
            return false;
        }

        $message = strtolower((string) ($payload['message'] ?? ''));

        return str_contains($message, 'invalid ip') || str_contains($message, 'incorrect ip');
    }

    protected function isUnavailable(array $payload): bool
    {
        if (($payload['success'] ?? true) !== false) {
            return false;
        }

        $message = strtolower((string) ($payload['message'] ?? ''));

        return ! str_contains($message, 'reserved') && ! str_contains($message, 'private');
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $connection = $this->arrayValue($payload, 'connection');
        $timezone = $this->arrayValue($payload, 'timezone');

        return $this->result(
            ($payload['success'] ?? false) === true ? 'success' : 'fail',
            [
                'continent' => $payload['continent_code'] ?? null,
                'country' => $payload['country_code'] ?? null,
                'region' => $payload['region_code'] ?? null,
                'city' => $payload['city'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'timezone' => $timezone['id'] ?? null,
                'as' => IpLookupFields::asLine($connection['asn'] ?? null, $connection['org'] ?? null),
                'asName' => $connection['org'] ?? null,
                'isp' => $connection['isp'] ?? null,
                'org' => $connection['org'] ?? null,
                'query' => $payload['ip'] ?? $ip,
            ],
        );
    }
}
