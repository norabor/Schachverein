<?php

namespace App\Support;

/**
 * IBAN checks (REQ-005): country, length and the ISO 13616 mod-97 checksum.
 */
final class Iban
{
    /** IBAN length per country (SWIFT IBAN registry). */
    private const LENGTHS = [
        'AD' => 24, 'AE' => 23, 'AL' => 28, 'AT' => 20, 'AZ' => 28, 'BA' => 20, 'BE' => 16,
        'BG' => 22, 'BH' => 22, 'BI' => 27, 'BR' => 29, 'BY' => 28, 'CH' => 21, 'CR' => 22,
        'CY' => 28, 'CZ' => 24, 'DE' => 22, 'DJ' => 27, 'DK' => 18, 'DO' => 28, 'EE' => 20,
        'EG' => 29, 'ES' => 24, 'FI' => 18, 'FK' => 18, 'FO' => 18, 'FR' => 27, 'GB' => 22,
        'GE' => 22, 'GI' => 23, 'GL' => 18, 'GR' => 27, 'GT' => 28, 'HN' => 28, 'HR' => 21,
        'HU' => 28, 'IE' => 22, 'IL' => 23, 'IQ' => 23, 'IS' => 26, 'IT' => 27, 'JO' => 30,
        'KW' => 30, 'KZ' => 20, 'LB' => 28, 'LC' => 32, 'LI' => 21, 'LT' => 20, 'LU' => 20,
        'LV' => 21, 'LY' => 25, 'MC' => 27, 'MD' => 24, 'ME' => 22, 'MK' => 19, 'MN' => 20,
        'MR' => 27, 'MT' => 31, 'MU' => 30, 'NI' => 28, 'NL' => 18, 'NO' => 15, 'OM' => 23,
        'PK' => 24, 'PL' => 28, 'PS' => 29, 'PT' => 25, 'QA' => 29, 'RO' => 24, 'RS' => 22,
        'RU' => 33, 'SA' => 24, 'SC' => 31, 'SD' => 18, 'SE' => 24, 'SI' => 19, 'SK' => 24,
        'SM' => 27, 'SO' => 23, 'ST' => 25, 'SV' => 28, 'TL' => 23, 'TN' => 24, 'TR' => 26,
        'UA' => 29, 'VA' => 22, 'VG' => 24, 'XK' => 20, 'YE' => 30,
    ];

    /** Remove spaces and make upper case: "de89 3704 ..." becomes "DE893704...". */
    public static function normalize(?string $iban): ?string
    {
        if ($iban === null) {
            return null;
        }

        $iban = strtoupper(preg_replace('/[\s\-.]+/', '', $iban));

        return $iban === '' ? null : $iban;
    }

    /** Group in blocks of four for display: DE89 3704 0044 0532 0130 00. */
    public static function format(?string $iban): ?string
    {
        $iban = self::normalize($iban);

        return $iban === null ? null : trim(chunk_split($iban, 4, ' '));
    }

    /**
     * Why the IBAN is invalid, or null when it is valid.
     */
    public static function error(string $iban): ?string
    {
        $iban = self::normalize($iban) ?? '';

        if (! preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{8,30}$/', $iban)) {
            return 'The IBAN must start with a country code and two check digits, for example DE89 3704 0044 0532 0130 00.';
        }

        $country = substr($iban, 0, 2);
        if (! isset(self::LENGTHS[$country])) {
            return "IBANs from country {$country} are not known.";
        }

        if (strlen($iban) !== self::LENGTHS[$country]) {
            return 'An IBAN from '.$country.' has '.self::LENGTHS[$country].' characters, this one has '.strlen($iban).'.';
        }

        if (! self::checksumIsValid($iban)) {
            return 'The IBAN check digits do not match. Please check for typing errors.';
        }

        return null;
    }

    public static function isValid(?string $iban): bool
    {
        return $iban !== null && self::error($iban) === null;
    }

    /** The national bank code, for example the Bankleitzahl of a German IBAN. */
    public static function bankCode(string $iban): ?string
    {
        $iban = self::normalize($iban);

        return match (substr((string) $iban, 0, 2)) {
            'DE' => substr($iban, 4, 8),
            'AT' => substr($iban, 4, 5),
            'CH', 'LI' => substr($iban, 4, 5),
            default => null,
        };
    }

    private static function checksumIsValid(string $iban): bool
    {
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $digits = '';
        foreach (str_split($rearranged) as $char) {
            $digits .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }

        // Process in chunks so the number fits into an integer.
        $remainder = 0;
        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder === 1;
    }
}
