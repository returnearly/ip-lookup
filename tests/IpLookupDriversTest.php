<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use ReturnEarly\IpLookup\Drivers\AbstractApiDriver;
use ReturnEarly\IpLookup\Drivers\DbIpDriver;
use ReturnEarly\IpLookup\Drivers\IpApiCoDriver;
use ReturnEarly\IpLookup\Drivers\IpApiDriver;
use ReturnEarly\IpLookup\Drivers\IpApiIsDriver;
use ReturnEarly\IpLookup\Drivers\IpDataDriver;
use ReturnEarly\IpLookup\Drivers\IpGeolocationDriver;
use ReturnEarly\IpLookup\Drivers\IpInfoDriver;
use ReturnEarly\IpLookup\Drivers\IpStackDriver;
use ReturnEarly\IpLookup\Drivers\IpWhoIsDriver;
use ReturnEarly\IpLookup\IpLookupData;

it('normalizes a provider payload', function (string $driver, array $config, string $url, array $payload, array $expected): void {
    foreach ($config as $key => $value) {
        config()->set($key, $value);
    }

    Http::preventStrayRequests();
    Http::fake([
        $url => Http::response($payload),
    ]);

    $lookup = app($driver)->lookup('8.8.8.8');

    expect($lookup)->toBeInstanceOf(IpLookupData::class);
    expect($lookup->provider)->toBe($expected['provider']);
    expect($lookup->status)->toBe('success');
    expect($lookup->countryCode)->toBe($expected['country']);
    expect($lookup->regionCode)->toBe($expected['region']);
    expect($lookup->city)->toBe($expected['city']);
    expect($lookup->as)->toBe($expected['as']);
    expect($lookup->asName)->toBe($expected['asName']);
    expect($lookup->proxy)->toBe($expected['proxy']);
    expect($lookup->vpn)->toBe($expected['vpn']);
    expect($lookup->tor)->toBe($expected['tor']);
    expect($lookup->hosting)->toBe($expected['hosting']);
    expect($lookup->abuser)->toBe($expected['abuser']);
    expect($lookup->vpnService)->toBe($expected['vpnService']);
})->with([
    'ip-api' => [
        IpApiDriver::class,
        [],
        'http://ip-api.com/*',
        [
            'status' => 'success',
            'countryCode' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asname' => 'GOOGLE',
            'org' => 'Google LLC',
            'reverse' => 'dns.google',
            'proxy' => false,
            'hosting' => true,
            'query' => '8.8.8.8',
        ],
        [
            'provider' => 'ip_api',
            'country' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asName' => 'GOOGLE',
            'proxy' => false,
            'vpn' => null,
            'tor' => null,
            'hosting' => true,
            'abuser' => null,
            'vpnService' => null,
        ],
    ],
    'ipinfo' => [
        IpInfoDriver::class,
        ['ip-lookup.ipinfo.key' => 'token'],
        'https://ipinfo.io/*',
        [
            'ip' => '8.8.8.8',
            'hostname' => 'dns.google',
            'city' => 'Mountain View',
            'region' => 'California',
            'country' => 'US',
            'loc' => '37.4056,-122.0775',
            'org' => 'AS15169 Google LLC',
            'privacy' => [
                'vpn' => true,
                'proxy' => false,
                'tor' => false,
                'hosting' => true,
                'service' => 'NordVPN',
            ],
        ],
        [
            'provider' => 'ipinfo',
            'country' => 'US',
            'region' => null,
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asName' => 'Google LLC',
            'proxy' => true,
            'vpn' => true,
            'tor' => false,
            'hosting' => true,
            'abuser' => null,
            'vpnService' => 'NordVPN',
        ],
    ],
    'ipapi.is' => [
        IpApiIsDriver::class,
        ['ip-lookup.ipapi_is.key' => 'secret'],
        'https://api.ipapi.is*',
        [
            'ip' => '8.8.8.8',
            'hostname' => 'dns.google',
            'is_datacenter' => true,
            'is_tor' => true,
            'is_proxy' => false,
            'is_vpn' => false,
            'is_abuser' => true,
            'is_mobile' => false,
            'company' => ['name' => 'Google LLC', 'type' => 'hosting'],
            'asn' => ['asn' => 15169, 'org' => 'Google LLC'],
            'location' => [
                'continent' => 'NA',
                'country_code' => 'US',
                'state' => 'California',
                'city' => 'Mountain View',
                'latitude' => 37.4,
                'longitude' => -122.08,
                'timezone' => 'America/Los_Angeles',
            ],
        ],
        [
            'provider' => 'ipapi_is',
            'country' => 'US',
            'region' => null,
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asName' => 'Google LLC',
            'proxy' => true,
            'vpn' => false,
            'tor' => true,
            'hosting' => true,
            'abuser' => true,
            'vpnService' => null,
        ],
    ],
    'ipdata' => [
        IpDataDriver::class,
        ['ip-lookup.ipdata.key' => 'token'],
        'https://api.ipdata.co/*',
        [
            'ip' => '8.8.8.8',
            'city' => 'Mountain View',
            'region_code' => 'CA',
            'country_code' => 'US',
            'asn' => ['asn' => 'AS15169', 'name' => 'Google LLC'],
            'company' => ['name' => 'Google LLC', 'type' => 'hosting'],
            'threat' => [
                'is_tor' => false,
                'is_proxy' => false,
                'is_datacenter' => true,
                'is_known_attacker' => true,
                'is_known_abuser' => false,
                'is_bogon' => false,
            ],
        ],
        [
            'provider' => 'ipdata',
            'country' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asName' => 'Google LLC',
            'proxy' => false,
            'vpn' => null,
            'tor' => false,
            'hosting' => true,
            'abuser' => true,
            'vpnService' => null,
        ],
    ],
    'ipgeolocation' => [
        IpGeolocationDriver::class,
        ['ip-lookup.ipgeolocation.key' => 'token'],
        'https://api.ipgeolocation.io/*',
        [
            'ip' => '8.8.8.8',
            'location' => [
                'country_code2' => 'US',
                'state_code' => 'US-TX',
                'city' => 'Dallas',
            ],
            'asn' => ['as_number' => 'AS15169', 'organization' => 'Google LLC'],
            'time_zone' => ['name' => 'America/Chicago'],
            'security' => [
                'is_tor' => false,
                'is_proxy' => false,
                'is_vpn' => true,
                'is_known_attacker' => false,
                'is_spam' => false,
                'is_cloud_provider' => true,
                'vpn_provider_names' => ['NordVPN'],
            ],
        ],
        [
            'provider' => 'ipgeolocation',
            'country' => 'US',
            'region' => 'TX',
            'city' => 'Dallas',
            'as' => 'AS15169 Google LLC',
            'asName' => 'Google LLC',
            'proxy' => true,
            'vpn' => true,
            'tor' => false,
            'hosting' => true,
            'abuser' => false,
            'vpnService' => 'NordVPN',
        ],
    ],
    'abstract' => [
        AbstractApiDriver::class,
        ['ip-lookup.abstract.key' => 'token'],
        'https://ipgeolocation.abstractapi.com/*',
        [
            'ip_address' => '8.8.8.8',
            'city' => 'Mountain View',
            'region_iso_code' => 'CA',
            'country_code' => 'US',
            'security' => ['is_vpn' => true],
            'timezone' => ['name' => 'America/Los_Angeles'],
            'connection' => [
                'autonomous_system_number' => 15169,
                'autonomous_system_organization' => 'Google LLC',
                'connection_type' => 'Cellular',
                'isp_name' => 'Google LLC',
                'organization_name' => 'Google LLC',
            ],
        ],
        [
            'provider' => 'abstract',
            'country' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asName' => 'Google LLC',
            'proxy' => true,
            'vpn' => true,
            'tor' => null,
            'hosting' => null,
            'abuser' => null,
            'vpnService' => null,
        ],
    ],
    'ipstack' => [
        IpStackDriver::class,
        ['ip-lookup.ipstack.key' => 'token'],
        'https://api.ipstack.com/*',
        [
            'ip' => '8.8.8.8',
            'country_code' => 'US',
            'region_code' => 'CA',
            'city' => 'Mountain View',
            'time_zone' => ['id' => 'America/Los_Angeles'],
            'connection' => ['asn' => 15169, 'isp' => 'Google LLC'],
            'security' => ['is_proxy' => false, 'is_tor' => true],
        ],
        [
            'provider' => 'ipstack',
            'country' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asName' => 'Google LLC',
            'proxy' => true,
            'vpn' => null,
            'tor' => true,
            'hosting' => null,
            'abuser' => null,
            'vpnService' => null,
        ],
    ],
    'ipapi.co' => [
        IpApiCoDriver::class,
        [],
        'https://ipapi.co/*',
        [
            'ip' => '8.8.8.8',
            'country' => 'US',
            'region_code' => 'CA',
            'city' => 'Mountain View',
            'asn' => 'AS15169',
            'org' => 'GOOGLE',
        ],
        [
            'provider' => 'ipapi_co',
            'country' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 GOOGLE',
            'asName' => 'GOOGLE',
            'proxy' => null,
            'vpn' => null,
            'tor' => null,
            'hosting' => null,
            'abuser' => null,
            'vpnService' => null,
        ],
    ],
    'db-ip' => [
        DbIpDriver::class,
        ['ip-lookup.db_ip.key' => 'paid-key'],
        'https://api.db-ip.com/*',
        [
            'ipAddress' => '8.8.8.8',
            'countryCode' => 'US',
            'stateProvCode' => 'CA',
            'city' => 'Mountain View',
            'asNumber' => 15169,
            'asName' => 'GOOGLE',
            'usageType' => 'hosting',
            'threatLevel' => 'high',
        ],
        [
            'provider' => 'db_ip',
            'country' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 GOOGLE',
            'asName' => 'GOOGLE',
            'proxy' => null,
            'vpn' => null,
            'tor' => null,
            'hosting' => true,
            'abuser' => true,
            'vpnService' => null,
        ],
    ],
    'ipwho.is' => [
        IpWhoIsDriver::class,
        [],
        'https://ipwho.is/*',
        [
            'success' => true,
            'ip' => '8.8.8.8',
            'country_code' => 'US',
            'region_code' => 'CA',
            'city' => 'Mountain View',
            'connection' => ['asn' => 15169, 'org' => 'Google LLC', 'isp' => 'Google LLC'],
            'timezone' => ['id' => 'America/Los_Angeles'],
        ],
        [
            'provider' => 'ipwhois',
            'country' => 'US',
            'region' => 'CA',
            'city' => 'Mountain View',
            'as' => 'AS15169 Google LLC',
            'asName' => 'Google LLC',
            'proxy' => null,
            'vpn' => null,
            'tor' => null,
            'hosting' => null,
            'abuser' => null,
            'vpnService' => null,
        ],
    ],
]);

it('uses the ip-api pro endpoint when a key is configured', function (): void {
    config()->set('ip-lookup.ip_api.key', 'pro-key');

    Http::preventStrayRequests();
    Http::fake([
        'https://pro.ip-api.com/*' => Http::response([
            'status' => 'success',
            'countryCode' => 'US',
            'query' => '8.8.8.8',
        ]),
    ]);

    $lookup = app(IpApiDriver::class)->lookup('8.8.8.8');

    expect($lookup->countryCode)->toBe('US');
    expect($lookup->provider)->toBe('ip_api');

    Http::assertSent(function ($request): bool {
        return str_starts_with($request->url(), 'https://pro.ip-api.com/json/')
            && str_contains($request->url(), 'key=pro-key');
    });
});

it('posts the ipapi.is key in the body', function (): void {
    config()->set('ip-lookup.ipapi_is.key', 'secret-key');

    Http::preventStrayRequests();
    Http::fake([
        'https://api.ipapi.is*' => Http::response([
            'ip' => '8.8.8.8',
            'is_datacenter' => false,
            'location' => ['country_code' => 'US'],
        ]),
    ]);

    app(IpApiIsDriver::class)->lookup('8.8.8.8');

    Http::assertSent(function ($request): bool {
        return $request->url() === 'https://api.ipapi.is'
            && $request['key'] === 'secret-key'
            && $request['q'] === '8.8.8.8';
    });
});

it('treats an ipgeolocation bogon response as a finished lookup', function (): void {
    config()->set('ip-lookup.ipgeolocation.key', 'token');

    Http::preventStrayRequests();
    Http::fake([
        'https://api.ipgeolocation.io/*' => Http::response('blocked', 423),
    ]);

    $lookup = app(IpGeolocationDriver::class)->lookup('0.0.0.0');

    expect($lookup->status)->toBe('fail');
    expect($lookup->provider)->toBe('ipgeolocation');
    expect($lookup->countryCode)->toBeNull();
});
