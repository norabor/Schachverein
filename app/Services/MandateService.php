<?php

namespace App\Services;

use App\Models\Member;
use App\Models\SepaMandate;
use App\Support\Audit;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** SEPA direct debit mandates (REQ-007). A member without an active mandate pays by bank transfer. */
final class MandateService
{
    public static function rules(?SepaMandate $mandate = null): array
    {
        return [
            'reference' => ['required', 'string', 'max:35', 'regex:/^[A-Za-z0-9+?\/\-:().,\' ]+$/',
                Rule::unique('sepa_mandates', 'reference')->ignore($mandate?->id)],
            'signed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'revoked_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:signed_on'],
        ];
    }

    private static function messages(): array
    {
        return [
            'reference.required' => 'Für die Lastschrift ist eine Mandatsreferenz nötig.',
            'reference.unique' => 'Diese Mandatsreferenz ist schon vergeben.',
            'reference.regex' => 'Die Mandatsreferenz darf nur Buchstaben, Ziffern und + ? / - : ( ) . , \' enthalten.',
            'signed_on.required' => 'Für die Lastschrift ist das Datum der Unterschrift nötig.',
            'signed_on.before_or_equal' => 'Das Unterschriftsdatum darf nicht in der Zukunft liegen.',
        ];
    }

    private static function names(): array
    {
        return ['reference' => 'Mandatsreferenz', 'signed_on' => 'Unterschrieben am', 'revoked_on' => 'Widerrufen am'];
    }

    public function create(Member $member, array $input): SepaMandate
    {
        $data = validator($input, self::rules(), self::messages(), self::names())->validate();
        if (empty($data['revoked_on']) && $member->activeMandate()->exists()) {
            // A new mandate replaces the active one.
            $member->mandates()->whereNull('revoked_on')->update(['revoked_on' => $data['signed_on']]);
        }
        if ($member->iban === null) {
            throw ValidationException::withMessages(['reference' => 'Für eine Lastschrift muss zuerst eine IBAN eingetragen sein.']);
        }
        $mandate = $member->mandates()->create($data);
        Audit::log('mandate.created', $member, ['reference' => $mandate->reference]);

        return $mandate;
    }

    public function update(SepaMandate $mandate, array $input): SepaMandate
    {
        $data = validator($input + $mandate->only(['reference']) + ['signed_on' => $mandate->signed_on->toDateString()],
            self::rules($mandate), self::messages(), self::names())->validate();
        $mandate->update($data);
        Audit::log('mandate.updated', $mandate->member, ['reference' => $mandate->reference]);

        return $mandate;
    }

    public function delete(SepaMandate $mandate): void
    {
        Audit::log('mandate.deleted', $mandate->member, ['reference' => $mandate->reference]);
        $mandate->delete();
    }
}
