<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup;

use ReturnEarly\IpLookup\Contracts\IpLookupDriver;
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
use ReturnEarly\IpLookup\Exceptions\IpLookupProvidersUnavailableException;
use ReturnEarly\IpLookup\Exceptions\IpLookupRejectedException;
use ReturnEarly\IpLookup\Exceptions\IpLookupUnavailableException;

/**
 * Walks the configured providers in order. A provider that is rate limited,
 * or whose circuit is already open from an earlier limit, is skipped.
 */
final readonly class IpLookupManager
{
    /**
     * @var array<string, class-string<IpLookupDriver>>
     */
    public const array DRIVERS = [
        'ip_api' => IpApiDriver::class,
        'ipinfo' => IpInfoDriver::class,
        'ipapi_is' => IpApiIsDriver::class,
        'ipdata' => IpDataDriver::class,
        'ipgeolocation' => IpGeolocationDriver::class,
        'abstract' => AbstractApiDriver::class,
        'ipstack' => IpStackDriver::class,
        'ipapi_co' => IpApiCoDriver::class,
        'db_ip' => DbIpDriver::class,
        'ipwhois' => IpWhoIsDriver::class,
    ];

    public function __construct(private IpLookupCircuit $circuit) {}

    public function lookup(string $ip): IpLookupData
    {
        $lastStatus = 0;

        foreach ($this->drivers() as $driver) {
            if ($this->circuit->open($driver->name())) {
                continue;
            }

            try {
                $lookup = $driver->lookup($ip);
            } catch (IpLookupRejectedException $exception) {
                throw $exception;
            } catch (IpLookupUnavailableException $exception) {
                $this->circuit->trip($driver->name(), $exception->retryAfterSeconds);
                $lastStatus = $exception->status;

                continue;
            }

            if ($lookup->cooldownSeconds !== null && $lookup->cooldownSeconds > 0) {
                $this->circuit->trip($driver->name(), $lookup->cooldownSeconds);
            }

            return $lookup;
        }

        throw new IpLookupProvidersUnavailableException($ip, $lastStatus);
    }

    /**
     * @return list<IpLookupDriver>
     */
    private function drivers(): array
    {
        $names = config('ip-lookup.drivers', []);

        if (! is_array($names)) {
            return [];
        }

        $drivers = [];

        foreach ($names as $name) {
            if (! is_string($name) || ! isset(self::DRIVERS[$name])) {
                continue;
            }

            $driver = app(self::DRIVERS[$name]);

            if (! $driver instanceof IpLookupDriver || ! $driver->configured()) {
                continue;
            }

            $drivers[] = $driver;
        }

        return $drivers;
    }
}
