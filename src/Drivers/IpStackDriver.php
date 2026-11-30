<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

final readonly class IpStackDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ipstack';
    }

    protected function send(string $ip): Response
    {
        return $this->client()->get('https://api.ipstack.com/'.$this->pathIp($ip), [
            'access_key' => $this->key(),
        ]);
    }

    protected function rateLimitedPayload(array $payload): bool
    {
        $type = strtolower((string) ($this->arrayValue($payload, 'error')['type'] ?? ''));

        return str_contains($type, 'limit') || str_contains($type, 'quota');
    }

    protected function isRejected(array $payload): bool
    {
        $type = strtolower((string) ($this->arrayValue($payload, 'error')['type'] ?? ''));

        return in_array($type, ['invalid_ip_address', 'invalid_ip', 'invalid_query'], true);
    }

    protected function isUnavailable(array $payload): bool
    {
        return array_key_exists('success', $payload) && $payload['success'] === false;
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $connection = $this->arrayValue($payload, 'connection');
        $timeZone = $this->arrayValue($payload, 'time_zone');
        $hasSecurity = is_array($payload['security'] ?? null);
        $security = $hasSecurity ? $payload['security'] : [];

        return $this->result(
            'success',
            [
                'continent' => $payload['continent_code'] ?? null,
                'country' => $payload['country_code'] ?? null,
                'region' => $payload['region_code'] ?? null,
                'city' => $payload['city'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'timezone' => $timeZone['id'] ?? null,
                'as' => IpLookupFields::asLine($connection['asn'] ?? null, $connection['isp'] ?? null),
                'asName' => $connection['isp'] ?? null,
                'isp' => $connection['isp'] ?? null,
                'org' => $connection['isp'] ?? null,
                'proxy' => $hasSecurity ? ($security['is_proxy'] ?? null) : null,
                'tor' => $hasSecurity ? ($security['is_tor'] ?? null) : null,
                'query' => $payload['ip'] ?? $ip,
            ],
        );
    }
}
