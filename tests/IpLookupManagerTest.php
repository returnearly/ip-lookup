<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use ReturnEarly\IpLookup\Exceptions\IpLookupProvidersUnavailableException;
use ReturnEarly\IpLookup\IpLookupManager;

it('skips a provider that reports its quota inside a 200 response', function (): void {
    config()->set('ip-lookup.drivers', ['ipstack', 'ipwhois']);
    config()->set('ip-lookup.ipstack.key', 'stack-key');

    Http::preventStrayRequests();
    Http::fake([
        'https://api.ipstack.com/*' => Http::response([
            'success' => false,
            'error' => ['code' => 104, 'type' => 'usage_limit_reached', 'info' => 'limit reached'],
        ]),
        'https://ipwho.is/*' => Http::response([
            'success' => true,
            'ip' => '8.8.8.8',
            'country_code' => 'IS',
            'city' => 'Reykjavik',
        ]),
    ]);

    $lookup = app(IpLookupManager::class)->lookup('8.8.8.8');

    expect($lookup->provider)->toBe('ipwhois');
    expect($lookup->city)->toBe('Reykjavik');
    expect($lookup->countryCode)->toBe('IS');
});

it('does not call a provider again after it was rate limited', function (): void {
    config()->set('ip-lookup.drivers', ['ip_api', 'ipwhois']);

    Http::preventStrayRequests();
    Http::fake([
        'http://ip-api.com/*' => Http::sequence()
            ->push(null, 429, ['Retry-After' => '120'])
            ->push(['status' => 'success', 'countryCode' => 'US', 'city' => 'Should Not Use', 'query' => '1.1.1.1'], 200),
        'https://ipwho.is/*' => Http::sequence()
            ->push(['success' => true, 'ip' => '8.8.8.8', 'country_code' => 'IS', 'city' => 'Reykjavik'], 200)
            ->push(['success' => true, 'ip' => '1.1.1.1', 'country_code' => 'AU', 'city' => 'Sydney'], 200),
    ]);

    $manager = app(IpLookupManager::class);

    expect($manager->lookup('8.8.8.8')->city)->toBe('Reykjavik');

    $second = $manager->lookup('1.1.1.1');

    expect($second->provider)->toBe('ipwhois');
    expect($second->city)->toBe('Sydney');
});

it('skips ip-api on the next lookup after the response says the minute quota is spent', function (): void {
    config()->set('ip-lookup.drivers', ['ip_api', 'ipwhois']);

    Http::preventStrayRequests();
    Http::fake([
        'http://ip-api.com/*' => Http::response([
            'status' => 'success',
            'countryCode' => 'US',
            'city' => 'Ashburn',
            'query' => '8.8.8.8',
        ], 200, ['X-Rl' => '0', 'X-Ttl' => '45']),
        'https://ipwho.is/*' => Http::response([
            'success' => true,
            'country_code' => 'DE',
            'city' => 'Berlin',
            'ip' => '1.1.1.1',
        ]),
    ]);

    $manager = app(IpLookupManager::class);
    $first = $manager->lookup('8.8.8.8');
    $second = $manager->lookup('1.1.1.1');

    expect($first->provider)->toBe('ip_api');
    expect($first->city)->toBe('Ashburn');
    expect($second->provider)->toBe('ipwhois');
    expect($second->city)->toBe('Berlin');
});

it('throws when every configured provider is already limited', function (): void {
    config()->set('ip-lookup.drivers', ['ipinfo']);
    config()->set('ip-lookup.ipinfo.key', 'token');

    Http::preventStrayRequests();
    Http::fake([
        'https://ipinfo.io/*' => Http::response(null, 429, ['Retry-After' => '30']),
    ]);

    expect(fn () => app(IpLookupManager::class)->lookup('8.8.8.8'))
        ->toThrow(IpLookupProvidersUnavailableException::class);

    expect(fn () => app(IpLookupManager::class)->lookup('8.8.8.8'))
        ->toThrow(IpLookupProvidersUnavailableException::class);

    Http::assertSentCount(1);
});
