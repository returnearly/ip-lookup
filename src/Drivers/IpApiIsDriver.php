<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

/**
 * ipapi.is. The key is posted in the JSON body so it is not part of the URL.
 */
final readonly class IpApiIsDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ipapi_is';
    }

    protected function send(string $ip): Response
    {
        return $this->client()->post('https://api.ipapi.is', [
            'q' => $ip,
            'key' => $this->key(),
        ]);
    }

    protected function rateLimitedPayload(array $payload): bool
    {
        return in_array($payload['error_code'] ?? null, [
            'ERR_QUOTA_EXCEEDED',
            'ERR_FREE_TIER_EXHAUSTED',
        ], true);
    }

    protected function isRejected(array $payload): bool
    {
        return ($payload['error_code'] ?? null) === 'ERR_INVALID_IP_OR_ASN';
    }

    protected function isUnavailable(array $payload): bool
    {
        return isset($payload['error']) || isset($payload['error_code']);
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $asn = $this->arrayValue($payload, 'asn');
        $location = $this->arrayValue($payload, 'location');
        $company = $payload['company'] ?? null;
        $vpn = $this->arrayValue($payload, 'vpn');

        if (is_array($company)) {
            $org = $company['name'] ?? null;
        } elseif (is_string($company)) {
            $org = $company;
        } else {
            $org = null;
        }

        if (is_string($payload['asn'] ?? null)) {
            $as = IpLookupFields::text($payload['asn']);
            $asName = IpLookupFields::nameWithoutAsn($payload['asn']);
            $isp = $asName;
        } else {
            $asName = IpLookupFields::text($asn['org'] ?? null);
            $as = IpLookupFields::asLine($asn['asn'] ?? null, $asName);
            $isp = $asName;
        }

        $flat = $location === [] && isset($payload['country']);

        return $this->result(
            ($payload['is_bogon'] ?? false) === true ? 'fail' : 'success',
            [
                'continent' => $location['continent'] ?? null,
                'country' => $flat ? null : ($location['country_code'] ?? null),
                'city' => $location['city'] ?? ($flat ? ($payload['city'] ?? null) : null),
                'latitude' => $location['latitude'] ?? ($flat ? ($payload['lat'] ?? null) : null),
                'longitude' => $location['longitude'] ?? ($flat ? ($payload['lon'] ?? null) : null),
                'timezone' => $location['timezone'] ?? ($flat ? ($payload['timezone'] ?? null) : null),
                'as' => $as,
                'asName' => $asName,
                'isp' => $isp,
                'org' => $org ?? ($flat ? $payload['company'] ?? null : null),
                'reverse' => $payload['hostname'] ?? null,
                'mobile' => $payload['is_mobile'] ?? null,
                'proxy' => $payload['is_proxy'] ?? null,
                'vpn' => IpLookupFields::truthy($payload['is_vpn'] ?? null),
                'tor' => $payload['is_tor'] ?? null,
                'hosting' => $payload['is_datacenter'] ?? null,
                'abuser' => $payload['is_abuser'] ?? null,
                'vpnService' => $vpn['service'] ?? null,
                'query' => $payload['ip'] ?? $ip,
            ],
        );
    }
}
