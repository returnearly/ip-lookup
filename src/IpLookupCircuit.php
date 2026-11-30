<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup;

use Illuminate\Support\Facades\Cache;

/**
 * Remembers a provider that has already exhausted its rate limit.
 *
 * The flag lives in cache so every Octane worker and queue process skips
 * that provider until the window resets. It is not stored on a static property.
 */
final class IpLookupCircuit
{
    public function open(string $provider): bool
    {
        return Cache::has($this->key($provider));
    }

    public function trip(string $provider, int $seconds): void
    {
        Cache::put($this->key($provider), true, max(1, min($seconds, 86400)));
    }

    private function key(string $provider): string
    {
        return 'ip-lookup:circuit:'.$provider;
    }
}
