<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

/**
 * IPinfo. Token is sent as a bearer header so it stays out of the URL.
 */
final readonly class IpInfoDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ipinfo';
    }

    protected function send(string $ip): Response
    {
        return $this->client()
            ->withToken((string) $this->key())
            ->get('https://ipinfo.io/'.$this->pathIp($ip).'/json');
    }

    protected function isUnavailable(array $payload): bool
    {
        return isset($payload['error']);
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $asn = $this->arrayValue($payload, 'asn');
        $privacy = $this->arrayValue($payload, 'privacy');
        $latitude = null;
        $longitude = null;
        $loc = IpLookupFields::text($payload['loc'] ?? null);

        if ($loc !== null && str_contains($loc, ',')) {
            [$latitude, $longitude] = array_map(trim(...), explode(',', $loc, 2));
        }

        if ($asn !== []) {
            $as = IpLookupFields::asLine($asn['asn'] ?? null, $asn['name'] ?? null);
            $asName = IpLookupFields::text($asn['name'] ?? null);
            $typeHosting = ($asn['type'] ?? null) === 'hosting';
        } else {
            $as = IpLookupFields::text($payload['org'] ?? null);
            $asName = IpLookupFields::nameWithoutAsn($payload['org'] ?? null);
            $typeHosting = false;
        }

        $hosting = $privacy['hosting'] ?? ($typeHosting ? true : null);

        return $this->result(
            ($payload['bogon'] ?? false) === true ? 'fail' : 'success',
            [
                'country' => $payload['country'] ?? null,
                'city' => $payload['city'] ?? null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'timezone' => $payload['timezone'] ?? null,
                'as' => $as,
                'asName' => $asName,
                'org' => $asName,
                'isp' => $asName,
                'reverse' => $payload['hostname'] ?? null,
                'proxy' => $privacy['proxy'] ?? null,
                'vpn' => $privacy['vpn'] ?? null,
                'tor' => $privacy['tor'] ?? null,
                'hosting' => $hosting,
                'vpnService' => $privacy['service'] ?? null,
                'query' => $payload['ip'] ?? $ip,
            ],
        );
    }
}
