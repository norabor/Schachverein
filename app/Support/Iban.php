<?php

namespace App\Support;

/** IBAN format and checksum check (ISO 13616, mod 97). */
final class Iban
{
    /** Length of the IBAN per country, for the SEPA countries and a few more. */
    public const LENGTHS = [
        'AD' => 24, 'AT' => 20, 'BE' => 16, 'BG' => 22, 'CH' => 21, 'CY' => 28, 'CZ' => 24, 'DE' => 22,
        'DK' => 18, 'EE' => 20, 'ES' => 24, 'FI' => 18, 'FO' => 18, 'FR' => 27, 'GB' => 22, 'GI' => 23,
        'GL' => 18, 'GR' => 27, 'HR' => 21, 'HU' => 28, 'IE' => 22, 'IS' => 26, 'IT' => 27, 'LI' => 21,
        'LT' => 20, 'LU' => 20, 'LV' => 21, 'MC' => 27, 'MT' => 31, 'NL' => 18, 'NO' => 15, 'PL' => 28,
        'PT' => 25, 'RO' => 24, 'SE' => 24, 'SI' => 19, 'SK' => 24, 'SM' => 27, 'VA' => 22,
        'TR' => 26, 'UA' => 29, 'RS' => 22, 'BA' => 20, 'ME' => 22, 'MK' => 19, 'AL' => 28, 'XK' => 20,
    ];

    public static function normalize(?string $iban): ?string
    {
        if ($iban === null) {
            return null;
        }
        $iban = strtoupper(preg_replace('/[\s-]+/', '', $iban));

        return $iban === '' ? null : $iban;
    }

    /** Returns null when valid, otherwise a German error message. */
    public static function error(string $iban): ?string
    {
        $iban = self::normalize($iban) ?? '';
        if (! preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{10,30}$/', $iban)) {
            return 'Die IBAN hat kein gültiges Format (Ländercode, zwei Prüfziffern, Kontokennung).';
        }
        $country = substr($iban, 0, 2);
        if (isset(self::LENGTHS[$country]) && strlen($iban) !== self::LENGTHS[$country]) {
            return sprintf('Eine IBAN aus %s hat %d Zeichen, diese hat %d.', $country, self::LENGTHS[$country], strlen($iban));
        }
        if (! self::checksumOk($iban)) {
            return 'Die Prüfziffer der IBAN stimmt nicht. Bitte auf Tippfehler prüfen.';
        }

        return null;
    }

    public static function isValid(?string $iban): bool
    {
        return $iban !== null && self::error($iban) === null;
    }

    private static function checksumOk(string $iban): bool
    {
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $digits = '';
        foreach (str_split($rearranged) as $char) {
            $digits .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }
        $remainder = 0;
        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder === 1;
    }

    /** National bank code inside the IBAN, where its position is known. */
    public static function bankCode(string $iban): ?string
    {
        $iban = self::normalize($iban);

        return match (substr($iban, 0, 2)) {
            'DE' => substr($iban, 4, 8),
            'AT' => substr($iban, 4, 5),
            'CH', 'LI' => substr($iban, 4, 5),
            'NL' => substr($iban, 4, 4),
            'BE' => substr($iban, 4, 3),
            'LU' => substr($iban, 4, 3),
            default => null,
        };
    }

    /** Groups of four for display, for example DE89 3704 0044 0532 0130 00. */
    public static function format(?string $iban): ?string
    {
        $iban = self::normalize($iban);

        return $iban === null ? null : trim(chunk_split($iban, 4, ' '));
    }
}
