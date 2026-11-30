<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

/**
 * ipapi.co. A key is optional; the free tier works without one and is used
 * as a fallback once earlier providers are rate limited.
 */
final readonly class IpApiCoDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ipapi_co';
    }

    public function configured(): bool
    {
        return true;
    }

    protected function send(string $ip): Response
    {
        $query = [];

        if ($this->key() !== null) {
            $query['key'] = $this->key();
        }

        return $this->client()->get('https://ipapi.co/'.$this->pathIp($ip).'/json/', $query);
    }

    protected function rateLimitedPayload(array $payload): bool
    {
        $reason = strtolower((string) ($payload['reason'] ?? ''));

        return str_contains($reason, 'rate') || str_contains($reason, 'limit');
    }

    protected function isRejected(array $payload): bool
    {
        $reason = strtolower((string) ($payload['reason'] ?? ''));

        return str_contains($reason, 'invalid ip') || str_contains($reason, 'invalid address');
    }

    protected function isUnavailable(array $payload): bool
    {
        if (($payload['error'] ?? false) !== true) {
            return false;
        }

        $reason = strtolower((string) ($payload['reason'] ?? ''));

        return ! str_contains($reason, 'reserved') && ! str_contains($reason, 'private');
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $failed = ($payload['error'] ?? false) === true;

        return $this->result(
            $failed ? 'fail' : 'success',
            [
                'continent' => $payload['continent_code'] ?? null,
                'country' => $payload['country'] ?? null,
                'region' => $payload['region_code'] ?? null,
                'city' => $payload['city'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'timezone' => $payload['timezone'] ?? null,
                'as' => IpLookupFields::asLine($payload['asn'] ?? null, $payload['org'] ?? null),
                'asName' => $payload['org'] ?? null,
                'org' => $payload['org'] ?? null,
                'isp' => $payload['org'] ?? null,
                'query' => $payload['ip'] ?? $ip,
            ],
        );
    }
}
