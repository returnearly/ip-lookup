<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

/**
 * DB-IP. Without DB_IP_KEY the free endpoint is used. A key returns the
 * fuller record, including coordinates and ASN.
 */
final readonly class DbIpDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'db_ip';
    }

    public function configured(): bool
    {
        return true;
    }

    protected function send(string $ip): Response
    {
        $token = $this->key() ?? 'free';

        return $this->client()->get('https://api.db-ip.com/v2/'.$token.'/'.$this->pathIp($ip));
    }

    protected function rateLimitedPayload(array $payload): bool
    {
        $error = strtolower((string) ($payload['error'] ?? ''));

        return str_contains($error, 'limit')
            || str_contains($error, 'quota')
            || str_contains($error, 'exceed');
    }

    protected function isRejected(array $payload): bool
    {
        $error = strtolower((string) ($payload['error'] ?? ''));

        return str_contains($error, 'invalid ip') || str_contains($error, 'invalid address');
    }

    protected function isUnavailable(array $payload): bool
    {
        return isset($payload['error']);
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $usage = strtolower((string) ($payload['usageType'] ?? ''));
        $threat = strtolower((string) ($payload['threatLevel'] ?? ''));

        return $this->result(
            'success',
            [
                'continent' => $payload['continentCode'] ?? null,
                'country' => $payload['countryCode'] ?? null,
                'region' => $payload['stateProvCode'] ?? null,
                'city' => $payload['city'] ?? null,
                'district' => $payload['district'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'timezone' => $payload['timeZone'] ?? null,
                'as' => IpLookupFields::asLine($payload['asNumber'] ?? null, $payload['asName'] ?? null),
                'asName' => $payload['asName'] ?? null,
                'isp' => $payload['isp'] ?? null,
                'org' => $payload['org'] ?? ($payload['asName'] ?? null),
                'hosting' => in_array($usage, ['hosting', 'datacenter', 'cdn'], true) ? true : null,
                'abuser' => $threat === 'high' ? true : null,
                'query' => $payload['ipAddress'] ?? $ip,
            ],
        );
    }
}
