# IP Lookup

Laravel drivers for the common IP intelligence APIs, normalized to one result. A provider that is rate limited is skipped until that window resets, and the next configured provider answers the same lookup.

## Install

```bash
composer require returnearly/ip-lookup
```

The service provider is discovered automatically. Environment variables are enough for API keys. Publish the config when you want to change the provider order:

```bash
php artisan vendor:publish --tag=ip-lookup-config
```

## Configuration

Providers run in this order. A keyed provider is skipped until its key is set.

- ip-api.com: no key. `IP_API_KEY` uses the Pro HTTPS endpoint.
- IPinfo: `IPINFO_TOKEN`
- ipapi.is: `IPAPI_IS_KEY`
- ipdata.co: `IPDATA_KEY`
- IPGeolocation.io: `IPGEOLOCATION_KEY`. Set `IPGEOLOCATION_INCLUDE_SECURITY=true` to request the paid security module.
- Abstract: `ABSTRACT_IP_KEY`
- ipstack: `IPSTACK_KEY`
- ipapi.co: optional `IPAPI_CO_KEY`
- DB-IP: optional `DB_IP_KEY`
- ipwho.is: no key

`IP_LOOKUP_TIMEOUT` is the HTTP timeout in seconds. The default is 4.

## Usage

```php
use ReturnEarly\IpLookup\IpLookupManager;

$lookup = app(IpLookupManager::class)->lookup('8.8.8.8');

$lookup->countryCode;
$lookup->provider;
$lookup->vpn;
```

`proxy` is true when the address is an open proxy, a VPN, or Tor. `vpn`, `tor`, and `abuser` stay null when the provider that answered cannot say. A provider that returns HTTP 429, a quota error, or a server error is skipped for the rest of its limit window. An invalid address is not sent to the next provider.
