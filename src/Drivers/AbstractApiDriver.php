<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

final readonly class AbstractApiDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'abstract';
    }

    protected function send(string $ip): Response
    {
        return $this->client()->get('https://ipgeolocation.abstractapi.com/v1/', [
            'api_key' => $this->key(),
            'ip_address' => $ip,
        ]);
    }

    protected function rateLimitedPayload(array $payload): bool
    {
        $code = strtolower((string) ($this->arrayValue($payload, 'error')['code'] ?? ''));

        return str_contains($code, 'rate') || str_contains($code, 'quota') || str_contains($code, 'limit');
    }

    protected function isRejected(array $payload): bool
    {
        $error = $this->arrayValue($payload, 'error');
        $code = strtolower((string) ($error['code'] ?? ''));
        $message = strtolower((string) ($error['message'] ?? ''));

        return str_contains($code, 'validation') && str_contains($message, 'ip');
    }

    protected function isUnavailable(array $payload): bool
    {
        return isset($payload['error']);
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $connection = $this->arrayValue($payload, 'connection');
        $security = $this->arrayValue($payload, 'security');
        $timezone = $this->arrayValue($payload, 'timezone');
        $type = strtolower((string) ($connection['connection_type'] ?? ''));
        $mobile = in_array($type, ['cellular', 'mobile'], true) ? true : null;

        return $this->result(
            'success',
            [
                'continent' => $payload['continent_code'] ?? null,
                'country' => $payload['country_code'] ?? null,
                'region' => $payload['region_iso_code'] ?? null,
                'city' => $payload['city'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'timezone' => $timezone['name'] ?? null,
                'as' => IpLookupFields::asLine(
                    $connection['autonomous_system_number'] ?? null,
                    $connection['autonomous_system_organization'] ?? null,
                ),
                'asName' => $connection['autonomous_system_organization'] ?? null,
                'isp' => $connection['isp_name'] ?? null,
                'org' => $connection['organization_name'] ?? null,
                'vpn' => $security['is_vpn'] ?? null,
                'mobile' => $mobile,
                'query' => $payload['ip_address'] ?? $ip,
            ],
        );
    }
}
