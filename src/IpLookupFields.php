<?php

declare(strict_types=1);

namespace ReturnEarly\IpLookup;

use Illuminate\Support\Str;

/**
 * Shared cleanup for provider fields that share a column.
 */
final class IpLookupFields
{
    public static function text(mixed $value, int $limit = 255): ?string
    {
        if (is_array($value) || is_object($value) || $value === null) {
            return null;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return Str::limit($value, $limit, '');
    }

    public static function country(mixed $value): ?string
    {
        $value = self::text($value, 8);

        if ($value === null) {
            return null;
        }

        $value = strtoupper($value);

        return strlen($value) === 2 && ctype_alpha($value) ? $value : null;
    }

    /**
     * A short region code that fits ip_addresses.region_code (char 3).
     * "US-CA" becomes "CA". Full names are dropped.
     */
    public static function region(mixed $value): ?string
    {
        $value = self::text($value, 32);

        if ($value === null) {
            return null;
        }

        $value = strtoupper($value);

        if (str_contains($value, '-')) {
            $value = substr($value, (int) strrpos($value, '-') + 1);
        }

        if (strlen($value) < 1 || strlen($value) > 3 || ! ctype_alnum($value)) {
            return null;
        }

        return $value;
    }

    public static function coordinate(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        if ($number < -180 || $number > 180) {
            return null;
        }

        return $number;
    }

    public static function flag(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (int) $value !== 0;
        }

        if (! is_string($value)) {
            return null;
        }

        return match (strtolower(trim($value))) {
            '1', 'true', 'yes' => true,
            '0', 'false', 'no' => false,
            default => null,
        };
    }

    /**
     * ipapi.is documents is_vpn as truthy, not always a boolean.
     */
    public static function truthy(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::flag($value) ?? (bool) $value;
    }

    public static function asn(mixed $value): ?string
    {
        if (is_int($value)) {
            return 'AS'.$value;
        }

        $text = self::text($value, 64);

        if ($text === null) {
            return null;
        }

        if (preg_match('/AS\s*(\d+)/i', $text, $matches) === 1) {
            return 'AS'.$matches[1];
        }

        if (preg_match('/^\d+$/', $text) === 1) {
            return 'AS'.$text;
        }

        return null;
    }

    public static function nameWithoutAsn(mixed $value): ?string
    {
        $text = self::text($value);

        if ($text === null) {
            return null;
        }

        $stripped = trim((string) preg_replace('/^AS\d+\s*/i', '', $text));

        return self::text($stripped);
    }

    public static function asLine(mixed $asn, mixed $name): ?string
    {
        $prefix = self::asn($asn) ?? self::asn($name);
        $label = self::nameWithoutAsn($name);

        if ($prefix !== null && $label !== null && strcasecmp($prefix, $label) === 0) {
            return $prefix;
        }

        if ($prefix === null && $label === null) {
            return null;
        }

        return self::text(trim(($prefix ?? '').' '.($label ?? '')));
    }

    /**
     * The stored proxy flag means any anonymizing address, which is how
     * ip-api's single proxy field already behaves.
     */
    public static function proxy(?bool $proxy, ?bool $vpn, ?bool $tor): ?bool
    {
        if ($proxy === true || $vpn === true || $tor === true) {
            return true;
        }

        if ($proxy === null && $vpn === null && $tor === null) {
            return null;
        }

        return false;
    }
}
