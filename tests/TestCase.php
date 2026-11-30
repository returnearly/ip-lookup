<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use ReturnEarly\IpLookup\IpLookupServiceProvider;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            IpLookupServiceProvider::class,
        ];
    }
}
