<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

/**
 * IPGeolocation.io v3. Security flags are requested only when
 * IPGEOLOCATION_INCLUDE_SECURITY is enabled, because that module is paid.
 */
final readonly class IpGeolocationDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ipgeolocation';
    }

    protected function send(string $ip): Response
    {
        $query = [
            'apiKey' => $this->key(),
            'ip' => $ip,
        ];

        if (config('ip-lookup.ipgeolocation.include_security') === true) {
            $query['include'] = 'security';
        }

        return $this->client()->get('https://api.ipgeolocation.io/v3/ipgeo', $query);
    }

    protected function failureBeforeBody(Response $response, string $ip): ?IpLookupData
    {
        if ($response->status() !== 423) {
            return null;
        }

        return $this->result('fail', ['query' => $ip]);
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $location = $this->arrayValue($payload, 'location');
        $asn = $this->arrayValue($payload, 'asn');
        $timeZone = $this->arrayValue($payload, 'time_zone');
        $hasSecurity = is_array($payload['security'] ?? null);
        $security = $hasSecurity ? $payload['security'] : [];
        $vpnService = null;

        if (is_array($security['vpn_provider_names'] ?? null)) {
            $vpnService = $security['vpn_provider_names'][0] ?? null;
        }

        $abuser = $hasSecurity
            ? (($security['is_known_attacker'] ?? false) || ($security['is_spam'] ?? false))
            : null;

        return $this->result(
            'success',
            [
                'continent' => $location['continent_code'] ?? null,
                'country' => $location['country_code2'] ?? null,
                'region' => $location['state_code'] ?? null,
                'city' => $location['city'] ?? null,
                'district' => $location['district'] ?? null,
                'latitude' => $location['latitude'] ?? null,
                'longitude' => $location['longitude'] ?? null,
                'timezone' => $timeZone['name'] ?? null,
                'as' => IpLookupFields::asLine($asn['as_number'] ?? null, $asn['organization'] ?? null),
                'asName' => $asn['organization'] ?? null,
                'isp' => $asn['organization'] ?? null,
                'org' => $asn['organization'] ?? null,
                'proxy' => $hasSecurity ? ($security['is_proxy'] ?? null) : null,
                'vpn' => $hasSecurity ? ($security['is_vpn'] ?? null) : null,
                'tor' => $hasSecurity ? ($security['is_tor'] ?? null) : null,
                'hosting' => $hasSecurity ? ($security['is_cloud_provider'] ?? null) : null,
                'abuser' => $abuser,
                'vpnService' => $vpnService,
                'query' => $payload['ip'] ?? $ip,
            ],
        );
    }
}
