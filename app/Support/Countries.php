<?php

namespace App\Support;

/**
 * Country and FIDE federation lists used by forms, validation and import.
 */
final class Countries
{
    /** @return array<string, string> code => English name, sorted by name */
    public static function options(): array
    {
        $options = array_map(fn (array $names) => $names[0], config('countries'));
        asort($options, SORT_LOCALE_STRING);

        return $options;
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(config('countries'));
    }

    public static function name(?string $code): ?string
    {
        return $code === null ? null : (config("countries.{$code}")[0] ?? $code);
    }

    /**
     * Find a country by code or by its English or German name, ignoring case.
     */
    public static function find(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $upper = mb_strtoupper($value);
        if (isset(config('countries')[$upper])) {
            return $upper;
        }

        foreach (config('countries') as $code => $names) {
            foreach ($names as $name) {
                if (mb_strtolower($name) === mb_strtolower($value)) {
                    return $code;
                }
            }
        }

        return null;
    }

    /** @return array<string, string> FIDE code => name */
    public static function fideOptions(): array
    {
        return config('fide');
    }
}
