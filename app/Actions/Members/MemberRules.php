<?php

namespace App\Actions\Members;

use App\Enums\Gender;
use App\Models\Member;
use App\Rules\PhoneNumber;
use App\Rules\ValidBic;
use App\Rules\ValidIban;
use App\Support\Countries;
use App\Support\Iban;
use App\Support\ZipCode;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Validation for member records, shared by the forms and the import
 * (REQ-001, REQ-002, REQ-004, REQ-005, REQ-016). Only the member number is
 * required; every other value is checked only when it is filled in.
 */
final class MemberRules
{
    /** Member fields that are stored on the members table. */
    public const MEMBER_FIELDS = [
        'member_number', 'first_name', 'last_name', 'birth_name', 'street', 'zip_code', 'city',
        'country', 'birth_date', 'place_of_birth', 'gender', 'mother_name', 'father_name',
        'phone', 'mobile_phone', 'email', 'mother_email', 'father_email', 'fide_id',
        'fide_nation', 'entry_date', 'leave_date',
    ];

    /** Bank fields, only for users who may see bank details (REQ-006). */
    public const BANK_FIELDS = ['iban', 'bic', 'bank_name', 'account_holder'];

    /**
     * Tidy input before validation: trim, upper-case codes, drop empty
     * nationalities, and remove spaces from IBAN and BIC.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        foreach ($input as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
                $input[$key] = $value === '' ? null : $value;
            }
        }

        foreach (['country', 'fide_nation'] as $key) {
            if (isset($input[$key])) {
                $input[$key] = strtoupper($input[$key]);
            }
        }

        if (array_key_exists('iban', $input)) {
            $input['iban'] = Iban::normalize($input['iban']);
        }

        if (isset($input['bic'])) {
            $input['bic'] = strtoupper(preg_replace('/\s+/', '', $input['bic']));
        }

        if (isset($input['fide_id'])) {
            $input['fide_id'] = preg_replace('/\s+/', '', (string) $input['fide_id']);
        }

        if (array_key_exists('nationalities', $input)) {
            $input['nationalities'] = array_values(array_unique(array_filter(
                array_map(fn ($code) => is_string($code) ? strtoupper(trim($code)) : null, (array) $input['nationalities'])
            )));
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $input  normalized input, used for rules that depend on other fields
     * @return array<string, mixed>
     */
    public static function rules(?Member $member, bool $withBank, array $input = []): array
    {
        $memberId = $member?->id;

        $rules = [
            'member_number' => [
                'required', 'string', 'max:50',
                Rule::unique('members', 'member_number')->ignore($memberId),
                Rule::unique('retired_member_numbers', 'member_number')
                    ->where(fn ($query) => $query->where('member_id', '!=', $memberId ?? 0)),
            ],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'birth_name' => ['nullable', 'string', 'max:100'],
            'street' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:20', self::zipCodeRule($input['country'] ?? null)],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', Rule::in(Countries::codes())],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', new PhoneNumber],
            'mobile_phone' => ['nullable', 'string', 'max:40', new PhoneNumber],
            'email' => ['nullable', 'email', 'max:255'],
            'mother_email' => ['nullable', 'email', 'max:255'],
            'father_email' => ['nullable', 'email', 'max:255'],
            'fide_id' => ['nullable', 'digits_between:1,10', Rule::unique('members', 'fide_id')->ignore($memberId)],
            'fide_nation' => ['nullable', Rule::in(array_keys(Countries::fideOptions()))],
            'entry_date' => ['nullable', 'date'],
            'leave_date' => ['nullable', 'date'],
            'nationalities' => ['nullable', 'array', 'max:5'],
            'nationalities.*' => ['distinct', Rule::in(Countries::codes())],
        ];

        if (! empty($input['entry_date'])) {
            $rules['leave_date'][] = 'after_or_equal:entry_date';
        }

        if ($withBank) {
            $rules += [
                'iban' => ['nullable', 'string', new ValidIban],
                'bic' => ['nullable', 'string', new ValidBic],
                'bank_name' => ['nullable', 'string', 'max:255'],
                'account_holder' => ['nullable', 'string', 'max:255'],
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'member_number.required' => 'Please enter a member number.',
            'member_number.unique' => 'This member number is already used by a current or former member.',
            'birth_date.before_or_equal' => 'The birth date cannot be in the future.',
            'leave_date.after_or_equal' => 'The date of leave cannot be before the date of entry.',
            'fide_id.unique' => 'This FIDE ID already belongs to another member.',
            'fide_id.digits_between' => 'The FIDE ID is a number with up to 10 digits.',
            'nationalities.*.in' => 'Please pick the nationality from the list.',
            'nationalities.*.distinct' => 'Each nationality can only be picked once.',
            'country.in' => 'Please pick the country from the list.',
            'fide_nation.in' => 'Please pick the FIDE nation from the list.',
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            'phone' => 'main phone',
            'mobile_phone' => 'mobile phone',
            'email' => 'main email',
            'mother_email' => 'email of the mother',
            'father_email' => 'email of the father',
            'fide_id' => 'FIDE ID',
            'iban' => 'IBAN',
            'bic' => 'BIC',
        ];
    }

    private static function zipCodeRule(?string $country): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($country) {
            if ($error = ZipCode::error((string) $value, $country)) {
                $fail($error);
            }
        };
    }
}
