<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\MembershipType;
use App\Enums\PaymentMethod;
use App\Enums\ReducedReason;
use App\Support\Countries;

/**
 * Columns of the member table (REQ-019): label, value type and how they can
 * be filtered. Types: text, number, date, list, bool.
 */
final class MemberColumns
{
    public const DEFAULT_VISIBLE = ['member_number', 'last_name', 'first_name', 'birth_date', 'city', 'email', 'entry_date', 'status'];

    /** @return array<string, array{label: string, type: string, options?: array<string,string>, bank?: bool}> */
    public static function all(): array
    {
        $enum = fn (string $class) => collect($class::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();

        return [
            'member_number' => ['label' => 'Mitgliedsnr.', 'type' => 'text'],
            'last_name' => ['label' => 'Nachname', 'type' => 'text'],
            'first_name' => ['label' => 'Vorname', 'type' => 'text'],
            'birth_name' => ['label' => 'Geburtsname', 'type' => 'text'],
            'street' => ['label' => 'Straße', 'type' => 'text'],
            'zip' => ['label' => 'PLZ', 'type' => 'text'],
            'city' => ['label' => 'Ort', 'type' => 'text'],
            'country' => ['label' => 'Land', 'type' => 'list', 'options' => Countries::all()],
            'birth_date' => ['label' => 'Geburtsdatum', 'type' => 'date'],
            'age' => ['label' => 'Alter', 'type' => 'number'],
            'place_of_birth' => ['label' => 'Geburtsort', 'type' => 'text'],
            'nationalities' => ['label' => 'Staatsangehörigkeit', 'type' => 'list', 'options' => Countries::all()],
            'gender' => ['label' => 'Geschlecht', 'type' => 'list', 'options' => $enum(Gender::class)],
            'mother_name' => ['label' => 'Name Mutter', 'type' => 'text'],
            'father_name' => ['label' => 'Name Vater', 'type' => 'text'],
            'phone' => ['label' => 'Telefon', 'type' => 'text'],
            'mobile' => ['label' => 'Mobil', 'type' => 'text'],
            'email' => ['label' => 'E-Mail', 'type' => 'text'],
            'email_mother' => ['label' => 'E-Mail Mutter', 'type' => 'text'],
            'email_father' => ['label' => 'E-Mail Vater', 'type' => 'text'],
            'iban' => ['label' => 'IBAN', 'type' => 'text', 'bank' => true],
            'bic' => ['label' => 'BIC', 'type' => 'text', 'bank' => true],
            'bank_name' => ['label' => 'Bank', 'type' => 'text', 'bank' => true],
            'account_holder' => ['label' => 'Kontoinhaber', 'type' => 'text', 'bank' => true],
            'payment_method' => ['label' => 'Zahlungsweise', 'type' => 'list', 'options' => [
                PaymentMethod::Sepa->value => PaymentMethod::Sepa->label(),
                PaymentMethod::Transfer->value => PaymentMethod::Transfer->label(),
            ]],
            'mandate_reference' => ['label' => 'Mandatsreferenz', 'type' => 'text'],
            'entry_date' => ['label' => 'Eintritt', 'type' => 'date'],
            'leave_date' => ['label' => 'Austritt', 'type' => 'date'],
            'status' => ['label' => 'Status', 'type' => 'list', 'options' => ['active' => 'aktiv', 'archived' => 'archiviert']],
            'fide_id' => ['label' => 'FIDE-ID', 'type' => 'number'],
            'fide_nation' => ['label' => 'FIDE-Föderation', 'type' => 'list', 'options' => config('fide.federations')],
            'membership_type' => ['label' => 'Mitgliedsart', 'type' => 'list', 'options' => $enum(MembershipType::class)],
            'reduced_reason' => ['label' => 'Ermäßigungsgrund', 'type' => 'list', 'options' => $enum(ReducedReason::class)],
            'reduced_valid_until' => ['label' => 'Ermäßigung bis', 'type' => 'date'],
            'bonn_pass' => ['label' => 'Bonn-Ausweis', 'type' => 'bool'],
            'bonn_pass_valid_until' => ['label' => 'Bonn-Ausweis bis', 'type' => 'date'],
            'family_group' => ['label' => 'Familie', 'type' => 'text'],
            'open_cents' => ['label' => 'Offen (€)', 'type' => 'number'],
            'comments' => ['label' => 'Bemerkungen', 'type' => 'text'],
        ];
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function isBank(string $key): bool
    {
        return (self::all()[$key]['bank'] ?? false) === true;
    }
}
