<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup;

use Illuminate\Support\ServiceProvider;

class IpLookupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/ip-lookup.php', 'ip-lookup');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                dirname(__DIR__).'/config/ip-lookup.php' => config_path('ip-lookup.php'),
            ], 'ip-lookup-config');
        }
    }
}
