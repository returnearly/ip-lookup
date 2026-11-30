<?php

declare(strict_types=1);

return [

    /*
    | Providers are tried in this order. A provider that returns 429 or
    | reports a spent quota is skipped until that window resets, and the
    | next configured provider answers the same lookup.
    |
    | ip-api, ipapi.co, DB-IP, and ipwho.is answer without a key. The others
    | are skipped until their key is set. IP_API_KEY switches ip-api to Pro.
    */

    'timeout' => (int) env('IP_LOOKUP_TIMEOUT', 4),

    'drivers' => [
        'ip_api',
        'ipinfo',
        'ipapi_is',
        'ipdata',
        'ipgeolocation',
        'abstract',
        'ipstack',
        'ipapi_co',
        'db_ip',
        'ipwhois',
    ],

    'ip_api' => [
        'key' => env('IP_API_KEY'),
    ],

    'ipinfo' => [
        'key' => env('IPINFO_TOKEN'),
    ],

    'ipapi_is' => [
        'key' => env('IPAPI_IS_KEY'),
    ],

    'ipdata' => [
        'key' => env('IPDATA_KEY'),
    ],

    'ipgeolocation' => [
        'key' => env('IPGEOLOCATION_KEY'),
        'include_security' => filter_var(env('IPGEOLOCATION_INCLUDE_SECURITY', false), FILTER_VALIDATE_BOOL),
    ],

    'abstract' => [
        'key' => env('ABSTRACT_IP_KEY'),
    ],

    'ipstack' => [
        'key' => env('IPSTACK_KEY'),
    ],

    'ipapi_co' => [
        'key' => env('IPAPI_CO_KEY'),
    ],

    'db_ip' => [
        'key' => env('DB_IP_KEY'),
    ],

];
