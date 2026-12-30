<?php

namespace App\Support;

/**
 * Postal code formats for the countries the club is most likely to see
 * (REQ-016, attribute 4). Countries not listed here accept any text.
 */
final class ZipCode
{
    /** @var array<string, array{0: string, 1: string}> pattern and example */
    private const FORMATS = [
        'DE' => ['\d{5}', '10115'],
        'AT' => ['\d{4}', '1010'],
        'CH' => ['\d{4}', '8001'],
        'LI' => ['\d{4}', '9490'],
        'LU' => ['(L-?)?\d{4}', '1009'],
        'BE' => ['\d{4}', '1000'],
        'NL' => ['\d{4} ?[A-Z]{2}', '1011 AB'],
        'DK' => ['\d{4}', '1050'],
        'FR' => ['\d{5}', '75001'],
        'IT' => ['\d{5}', '00118'],
        'ES' => ['\d{5}', '28001'],
        'PT' => ['\d{4}-\d{3}', '1000-001'],
        'PL' => ['\d{2}-\d{3}', '00-001'],
        'CZ' => ['\d{3} ?\d{2}', '110 00'],
        'SK' => ['\d{3} ?\d{2}', '811 01'],
        'HU' => ['\d{4}', '1011'],
        'SI' => ['\d{4}', '1000'],
        'HR' => ['\d{5}', '10000'],
        'RS' => ['\d{5}', '11000'],
        'RO' => ['\d{6}', '010011'],
        'BG' => ['\d{4}', '1000'],
        'GR' => ['\d{3} ?\d{2}', '105 57'],
        'TR' => ['\d{5}', '06100'],
        'SE' => ['\d{3} ?\d{2}', '111 22'],
        'NO' => ['\d{4}', '0150'],
        'FI' => ['\d{5}', '00100'],
        'UA' => ['\d{5}', '01001'],
        'RU' => ['\d{6}', '101000'],
        'US' => ['\d{5}(-\d{4})?', '10001'],
        'GB' => ['[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}', 'SW1A 1AA'],
    ];

    /** The expected format as an example, or null if the value is fine. */
    public static function error(string $zip, ?string $country): ?string
    {
        $format = self::FORMATS[$country ?? ''] ?? null;
        if ($format === null) {
            return null;
        }

        return preg_match('/^'.$format[0].'$/i', trim($zip))
            ? null
            : "The zip code does not match the format for this country, for example {$format[1]}.";
    }
}
