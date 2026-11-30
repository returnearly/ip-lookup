<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;

/**
 * ip-api.com. The free endpoint needs no key. IP_API_KEY switches the
 * driver to the commercial Pro endpoint.
 */
final readonly class IpApiDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ip_api';
    }

    public function configured(): bool
    {
        return true;
    }

    protected function send(string $ip): Response
    {
        $key = $this->key();
        $endpoint = $key !== null
            ? 'https://pro.ip-api.com/json/'
            : 'http://ip-api.com/json/';

        $query = [
            'fields' => implode(',', [
                'status',
                'message',
                'continentCode',
                'countryCode',
                'region',
                'city',
                'lat',
                'lon',
                'timezone',
                'isp',
                'org',
                'as',
                'asname',
                'reverse',
                'mobile',
                'proxy',
                'hosting',
                'query',
                'district',
            ]),
        ];

        if ($key !== null) {
            $query['key'] = $key;
        }

        return $this->client()->get($endpoint.$this->pathIp($ip), $query);
    }

    protected function isRejected(array $payload): bool
    {
        return ($payload['status'] ?? null) === 'fail'
            && str_contains(strtolower((string) ($payload['message'] ?? '')), 'invalid');
    }

    protected function isUnavailable(array $payload): bool
    {
        return ! array_key_exists('status', $payload);
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $cooldown = null;

        if ($this->header($response, 'X-Rl') === '0') {
            $ttl = $this->header($response, 'X-Ttl');

            if ($ttl !== null && is_numeric($ttl)) {
                $cooldown = $this->boundedSeconds((int) $ttl);
            }
        }

        return $this->result(
            ($payload['status'] ?? null) === 'success' ? 'success' : 'fail',
            [
                'continent' => $payload['continentCode'] ?? null,
                'country' => $payload['countryCode'] ?? null,
                'region' => $payload['region'] ?? null,
                'city' => $payload['city'] ?? null,
                'district' => $payload['district'] ?? null,
                'latitude' => $payload['lat'] ?? null,
                'longitude' => $payload['lon'] ?? null,
                'timezone' => $payload['timezone'] ?? null,
                'as' => $payload['as'] ?? null,
                'asName' => $payload['asname'] ?? null,
                'isp' => $payload['isp'] ?? null,
                'org' => $payload['org'] ?? null,
                'reverse' => $payload['reverse'] ?? null,
                'mobile' => $payload['mobile'] ?? null,
                'proxy' => $payload['proxy'] ?? null,
                'hosting' => $payload['hosting'] ?? null,
                'query' => $payload['query'] ?? $ip,
            ],
            $cooldown,
        );
    }
}
