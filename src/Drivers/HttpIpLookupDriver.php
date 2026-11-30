<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Drivers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use ReturnEarly\IpLookup\Contracts\IpLookupDriver;
use ReturnEarly\IpLookup\Exceptions\IpLookupRejectedException;
use ReturnEarly\IpLookup\Exceptions\IpLookupUnavailableException;
use ReturnEarly\IpLookup\IpLookupData;
use ReturnEarly\IpLookup\IpLookupFields;

abstract readonly class HttpIpLookupDriver implements IpLookupDriver
{
    public function configured(): bool
    {
        return $this->key() !== null;
    }

    public function lookup(string $ip): IpLookupData
    {
        try {
            $response = $this->send($ip);
        } catch (ConnectionException) {
            throw new IpLookupUnavailableException($this->name(), $ip, 0, 60);
        }

        if ($response->status() === 429) {
            throw new IpLookupUnavailableException($this->name(), $ip, 429, $this->retryAfterSeconds($response));
        }

        if ($response->serverError() || in_array($response->status(), [401, 402, 403], true)) {
            $pause = $response->serverError() ? 60 : 3600;

            throw new IpLookupUnavailableException($this->name(), $ip, $response->status(), $pause);
        }

        if ($early = $this->failureBeforeBody($response, $ip)) {
            return $early;
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new IpLookupUnavailableException($this->name(), $ip, $response->status(), 60);
        }

        if ($this->rateLimitedPayload($payload)) {
            throw new IpLookupUnavailableException($this->name(), $ip, $response->status(), $this->retryAfterSeconds($response));
        }

        if ($this->isRejected($payload)) {
            throw new IpLookupRejectedException($this->name(), $ip);
        }

        if (! $response->successful() || $this->isUnavailable($payload)) {
            throw new IpLookupUnavailableException($this->name(), $ip, $response->status(), 60);
        }

        return $this->map($ip, $payload, $response);
    }

    abstract protected function send(string $ip): Response;

    /**
     * @param  array<string, mixed>  $payload
     */
    abstract protected function map(string $ip, array $payload, Response $response): IpLookupData;

    protected function failureBeforeBody(Response $response, string $ip): ?IpLookupData
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function rateLimitedPayload(array $payload): bool
    {
        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function isRejected(array $payload): bool
    {
        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function isUnavailable(array $payload): bool
    {
        return false;
    }

    protected function client(): PendingRequest
    {
        return Http::connectTimeout(2)
            ->timeout((int) config('ip-lookup.timeout', 4))
            ->acceptJson();
    }

    protected function key(): ?string
    {
        $key = config('ip-lookup.'.$this->name().'.key');

        if (! is_string($key)) {
            return null;
        }

        $key = trim($key);

        return $key === '' ? null : $key;
    }

    protected function pathIp(string $ip): string
    {
        return rawurlencode($ip);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function arrayValue(array $payload, string $key): array
    {
        $value = $payload[$key] ?? null;

        return is_array($value) ? $value : [];
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    protected function result(string $status, array $fields, ?int $cooldownSeconds = null): IpLookupData
    {
        $vpn = IpLookupFields::flag($fields['vpn'] ?? null);
        $tor = IpLookupFields::flag($fields['tor'] ?? null);
        $proxy = IpLookupFields::flag($fields['proxy'] ?? null);

        return new IpLookupData(
            provider: $this->name(),
            status: $status,
            continentCode: IpLookupFields::country($fields['continent'] ?? null),
            countryCode: IpLookupFields::country($fields['country'] ?? null),
            regionCode: IpLookupFields::region($fields['region'] ?? null),
            city: IpLookupFields::text($fields['city'] ?? null),
            district: IpLookupFields::text($fields['district'] ?? null),
            latitude: IpLookupFields::coordinate($fields['latitude'] ?? null),
            longitude: IpLookupFields::coordinate($fields['longitude'] ?? null),
            timezone: IpLookupFields::text($fields['timezone'] ?? null),
            as: IpLookupFields::text($fields['as'] ?? null),
            asName: IpLookupFields::text($fields['asName'] ?? null),
            isp: IpLookupFields::text($fields['isp'] ?? null),
            org: IpLookupFields::text($fields['org'] ?? null),
            reverse: IpLookupFields::text($fields['reverse'] ?? null),
            mobile: IpLookupFields::flag($fields['mobile'] ?? null),
            proxy: IpLookupFields::proxy($proxy, $vpn, $tor),
            vpn: $vpn,
            tor: $tor,
            hosting: IpLookupFields::flag($fields['hosting'] ?? null),
            abuser: IpLookupFields::flag($fields['abuser'] ?? null),
            vpnService: IpLookupFields::text($fields['vpnService'] ?? null),
            query: IpLookupFields::text($fields['query'] ?? null),
            cooldownSeconds: $cooldownSeconds,
        );
    }

    protected function retryAfterSeconds(Response $response): int
    {
        $retryAfter = $this->header($response, 'Retry-After');

        if ($retryAfter !== null) {
            if (is_numeric($retryAfter)) {
                return $this->boundedSeconds((int) $retryAfter);
            }

            $timestamp = strtotime($retryAfter);

            if ($timestamp !== false) {
                return $this->boundedSeconds($timestamp - time());
            }
        }

        $ttl = $this->header($response, 'X-Ttl');

        if ($ttl !== null && is_numeric($ttl)) {
            return $this->boundedSeconds((int) $ttl);
        }

        return 60;
    }

    protected function boundedSeconds(int $seconds): int
    {
        return max(1, min($seconds, 86400));
    }

    protected function header(Response $response, string $name): ?string
    {
        $value = $response->header($name);

        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }
}
