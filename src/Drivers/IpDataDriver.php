<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\Response;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

final readonly class IpDataDriver extends HttpIpLookupDriver
{
    public function name(): string
    {
        return 'ipdata';
    }

    protected function send(string $ip): Response
    {
        return $this->client()->get('https://api.ipdata.co/'.$this->pathIp($ip), [
            'api-key' => $this->key(),
        ]);
    }

    protected function isUnavailable(array $payload): bool
    {
        return ! isset($payload['ip']) && isset($payload['message']);
    }

    protected function map(string $ip, array $payload, Response $response): IpLookupData
    {
        $asn = $this->arrayValue($payload, 'asn');
        $company = $this->arrayValue($payload, 'company');
        $threat = $this->arrayValue($payload, 'threat');
        $timeZone = $this->arrayValue($payload, 'time_zone');
        $bogon = ($threat['is_bogon'] ?? false) === true;

        $hosting = $threat['is_datacenter'] ?? null;

        if ($hosting === null && ($company['type'] ?? null) === 'hosting') {
            $hosting = true;
        }

        $abuser = $threat === []
            ? null
            : (($threat['is_known_abuser'] ?? false) || ($threat['is_known_attacker'] ?? false));

        return $this->result(
            $bogon ? 'fail' : 'success',
            [
                'continent' => $payload['continent_code'] ?? null,
                'country' => $payload['country_code'] ?? null,
                'region' => $payload['region_code'] ?? null,
                'city' => $payload['city'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'timezone' => $timeZone['name'] ?? null,
                'as' => IpLookupFields::asLine($asn['asn'] ?? null, $asn['name'] ?? null),
                'asName' => $asn['name'] ?? null,
                'isp' => $company['name'] ?? ($asn['name'] ?? null),
                'org' => $company['name'] ?? null,
                'proxy' => $threat['is_proxy'] ?? null,
                'tor' => $threat['is_tor'] ?? null,
                'hosting' => $hosting,
                'abuser' => $abuser,
                'query' => $payload['ip'] ?? $ip,
            ],
        );
    }
}
