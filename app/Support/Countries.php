<?php

namespace App\Support;

use Symfony\Component\Intl\Countries as IntlCountries;

/** Country list in German (REQ-004, REQ-016). */
final class Countries
{
    /** @return array<string, string> ISO code => German name, sorted by name */
    public static function all(): array
    {
        static $names;

        return $names ??= IntlCountries::getNames('de');
    }

    public static function codes(): array
    {
        return array_keys(self::all());
    }

    public static function name(?string $code): ?string
    {
        return $code === null ? null : (self::all()[$code] ?? $code);
    }

    /** Zip code formats where known (REQ-016, attribute 4). */
    public const ZIP_PATTERNS = [
        'DE' => ['/^\d{5}$/', '5 Ziffern, zum Beispiel 53111'],
        'AT' => ['/^\d{4}$/', '4 Ziffern'],
        'CH' => ['/^\d{4}$/', '4 Ziffern'],
        'LI' => ['/^\d{4}$/', '4 Ziffern'],
        'BE' => ['/^\d{4}$/', '4 Ziffern'],
        'LU' => ['/^(L-)?\d{4}$/', '4 Ziffern'],
        'DK' => ['/^\d{4}$/', '4 Ziffern'],
        'NL' => ['/^\d{4} ?[A-Z]{2}$/i', '4 Ziffern und 2 Buchstaben, zum Beispiel 1234 AB'],
        'FR' => ['/^\d{5}$/', '5 Ziffern'],
        'IT' => ['/^\d{5}$/', '5 Ziffern'],
        'ES' => ['/^\d{5}$/', '5 Ziffern'],
        'FI' => ['/^\d{5}$/', '5 Ziffern'],
        'TR' => ['/^\d{5}$/', '5 Ziffern'],
        'GR' => ['/^\d{3} ?\d{2}$/', '5 Ziffern'],
        'SE' => ['/^\d{3} ?\d{2}$/', '5 Ziffern'],
        'CZ' => ['/^\d{3} ?\d{2}$/', '5 Ziffern'],
        'SK' => ['/^\d{3} ?\d{2}$/', '5 Ziffern'],
        'PL' => ['/^\d{2}-\d{3}$/', 'im Format 00-000'],
        'PT' => ['/^\d{4}-\d{3}$/', 'im Format 0000-000'],
        'US' => ['/^\d{5}(-\d{4})?$/', '5 Ziffern'],
        'GB' => ['/^[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}$/i', 'britisches Format, zum Beispiel SW1A 1AA'],
    ];
}
