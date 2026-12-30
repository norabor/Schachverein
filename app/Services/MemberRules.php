<?php

namespace App\Services;

use App\Enums\Gender;
use App\Enums\MembershipType;
use App\Enums\ReducedReason;
use App\Models\FamilyGroup;
use App\Models\Member;
use App\Rules\LastDayOfMonth;
use App\Rules\ValidBic;
use App\Rules\ValidIban;
use App\Rules\ValidPhone;
use App\Rules\ValidZip;
use App\Support\Countries;
use App\Support\Iban;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The one set of member attributes and their checks (REQ-016). Used by the
 * API, and therefore by the interface, and by every import (REQ-015, REQ-018).
 */
final class MemberRules
{
    public const TEXT_FIELDS = [
        'member_number', 'first_name', 'last_name', 'birth_name', 'street', 'zip', 'city', 'country',
        'birth_date', 'place_of_birth', 'gender', 'mother_name', 'father_name', 'phone', 'mobile', 'email',
        'email_mother', 'email_father', 'iban', 'bic', 'bank_name', 'account_holder', 'entry_date',
        'leave_date', 'fide_id', 'fide_nation', 'comments', 'membership_type', 'reduced_reason',
        'reduced_valid_until', 'bonn_pass_valid_until',
    ];

    /** Trims values, turns empty strings into null and normalises codes. */
    public static function normalize(array $data): array
    {
        foreach (self::TEXT_FIELDS as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if (is_string($value)) {
                $value = $field === 'comments' ? rtrim($value) : trim($value);
            }
            $data[$field] = ($value === '' ? null : $value);
        }
        if (isset($data['iban'])) {
            $data['iban'] = Iban::normalize((string) $data['iban']);
        }
        foreach (['bic', 'country', 'fide_nation'] as $upper) {
            if (isset($data[$upper]) && is_string($data[$upper])) {
                $data[$upper] = strtoupper(str_replace(' ', '', $data[$upper]));
            }
        }
        foreach (['email', 'email_mother', 'email_father'] as $email) {
            if (isset($data[$email]) && is_string($data[$email])) {
                $data[$email] = strtolower($data[$email]);
            }
        }
        if (array_key_exists('nationalities', $data)) {
            $list = $data['nationalities'];
            if (is_string($list)) {
                $list = preg_split('/[\s,;|]+/', $list, -1, PREG_SPLIT_NO_EMPTY);
            }
            $data['nationalities'] = is_array($list)
                ? array_values(array_unique(array_map(fn ($c) => strtoupper(trim((string) $c)), $list)))
                : $list;
        }
        if (array_key_exists('bonn_pass', $data) && ! is_bool($data['bonn_pass'])) {
            $parsed = filter_var($data['bonn_pass'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            $data['bonn_pass'] = $parsed ?? $data['bonn_pass'];
        }
        if (array_key_exists('family_group_id', $data) && $data['family_group_id'] === '') {
            $data['family_group_id'] = null;
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public static function rules(?Member $member, array $data, bool $partial = false): array
    {
        $country = $data['country'] ?? $member?->country ?? null;
        $entry = $data['entry_date'] ?? $member?->entry_date?->toDateString();
        $req = $partial ? 'sometimes' : 'nullable';

        return [
            'member_number' => [
                $partial ? 'sometimes' : 'required', 'required', 'string', 'max:50',
                Rule::unique('members', 'member_number')->ignore($member?->id),
                Rule::unique('retired_member_numbers', 'member_number'),
            ],
            'first_name' => [$req, 'nullable', 'string', 'max:100'],
            'last_name' => [$req, 'nullable', 'string', 'max:100'],
            'birth_name' => [$req, 'nullable', 'string', 'max:100'],
            'street' => [$req, 'nullable', 'string', 'max:200'],
            'zip' => [$req, 'nullable', 'string', new ValidZip($country)],
            'city' => [$req, 'nullable', 'string', 'max:100'],
            'country' => [$req, 'nullable', Rule::in(Countries::codes())],
            'birth_date' => [$req, 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'place_of_birth' => [$req, 'nullable', 'string', 'max:100'],
            'nationalities' => [$req, 'nullable', 'array'],
            'nationalities.*' => ['string', 'distinct', Rule::in(Countries::codes())],
            'gender' => [$req, 'nullable', Rule::enum(Gender::class)],
            'mother_name' => [$req, 'nullable', 'string', 'max:200'],
            'father_name' => [$req, 'nullable', 'string', 'max:200'],
            'phone' => [$req, 'nullable', 'string', new ValidPhone],
            'mobile' => [$req, 'nullable', 'string', new ValidPhone],
            'email' => [$req, 'nullable', 'string', 'max:254', 'email:rfc'],
            'email_mother' => [$req, 'nullable', 'string', 'max:254', 'email:rfc'],
            'email_father' => [$req, 'nullable', 'string', 'max:254', 'email:rfc'],
            'iban' => [$req, 'nullable', 'string', new ValidIban],
            'bic' => [$req, 'nullable', 'string', new ValidBic],
            'bank_name' => [$req, 'nullable', 'string', 'max:200'],
            'account_holder' => [$req, 'nullable', 'string', 'max:200'],
            'entry_date' => [$req, 'nullable', 'date_format:Y-m-d'],
            'leave_date' => array_values(array_filter([
                $req, 'nullable', 'date_format:Y-m-d', new LastDayOfMonth,
                $entry ? 'after_or_equal:'.$entry : null,
            ])),
            'fide_id' => [
                $req, 'nullable', 'regex:/^\d{1,10}$/',
                Rule::unique('members', 'fide_id')->ignore($member?->id),
            ],
            'fide_nation' => [$req, 'nullable', Rule::in(array_keys(config('fide.federations')))],
            'comments' => [$req, 'nullable', 'string'],
            'membership_type' => [$req, 'nullable', Rule::enum(MembershipType::class)],
            'reduced_reason' => [$req, 'nullable', Rule::enum(ReducedReason::class)],
            'reduced_valid_until' => [$req, 'nullable', 'date_format:Y-m-d'],
            'bonn_pass' => [$req, 'nullable', 'boolean'],
            'bonn_pass_valid_until' => [$req, 'nullable', 'date_format:Y-m-d'],
            'family_group_id' => [$req, 'nullable', 'integer', Rule::exists(FamilyGroup::class, 'id')],
        ];
    }

    public static function messages(): array
    {
        return [
            'member_number.required' => 'Die Mitgliedsnummer ist das einzige Pflichtfeld und muss angegeben werden.',
            'member_number.unique' => 'Diese Mitgliedsnummer ist schon vergeben oder wurde früher vergeben. Nummern werden nie wiederverwendet.',
            'fide_id.unique' => 'Diese FIDE-ID gehört schon zu einem anderen Mitglied.',
            'fide_id.regex' => 'Die FIDE-ID besteht aus bis zu 10 Ziffern.',
            'birth_date.before_or_equal' => 'Das Geburtsdatum darf nicht in der Zukunft liegen.',
            'leave_date.after_or_equal' => 'Das Austrittsdatum darf nicht vor dem Eintrittsdatum liegen.',
            'email.email' => 'Bitte eine gültige E-Mail-Adresse angeben.',
            'email_mother.email' => 'Bitte eine gültige E-Mail-Adresse angeben.',
            'email_father.email' => 'Bitte eine gültige E-Mail-Adresse angeben.',
            'nationalities.*.in' => 'Bitte die Staatsangehörigkeit aus der Länderliste wählen.',
            'country.in' => 'Bitte das Land aus der Länderliste wählen.',
            'fide_nation.in' => 'Bitte die FIDE-Föderation aus der Liste wählen.',
        ];
    }

    /**
     * Validates member data and returns the clean values.
     *
     * @throws ValidationException
     */
    public static function validate(array $data, ?Member $member = null, bool $partial = false): array
    {
        $data = self::normalize($data);
        $validator = Validator::make($data, self::rules($member, $data, $partial), self::messages(), self::attributeNames());

        return $validator->validate();
    }

    /** German field names for messages. */
    public static function attributeNames(): array
    {
        return [
            'member_number' => 'Mitgliedsnummer', 'first_name' => 'Vorname', 'last_name' => 'Nachname',
            'birth_name' => 'Geburtsname', 'street' => 'Straße', 'zip' => 'Postleitzahl', 'city' => 'Ort',
            'country' => 'Land', 'birth_date' => 'Geburtsdatum', 'place_of_birth' => 'Geburtsort',
            'nationalities' => 'Staatsangehörigkeit', 'gender' => 'Geschlecht', 'mother_name' => 'Name der Mutter',
            'father_name' => 'Name des Vaters', 'phone' => 'Telefon', 'mobile' => 'Mobiltelefon',
            'email' => 'E-Mail', 'email_mother' => 'E-Mail Mutter', 'email_father' => 'E-Mail Vater',
            'iban' => 'IBAN', 'bic' => 'BIC', 'bank_name' => 'Bank', 'account_holder' => 'Kontoinhaber',
            'entry_date' => 'Eintrittsdatum', 'leave_date' => 'Austrittsdatum', 'fide_id' => 'FIDE-ID',
            'fide_nation' => 'FIDE-Föderation', 'comments' => 'Bemerkungen', 'membership_type' => 'Mitgliedsart',
            'reduced_reason' => 'Ermäßigungsgrund', 'reduced_valid_until' => 'Ermäßigung gültig bis',
            'bonn_pass' => 'Bonn-Ausweis', 'bonn_pass_valid_until' => 'Bonn-Ausweis gültig bis',
            'family_group_id' => 'Familie',
        ];
    }
}
