<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** BIC: 8 or 11 characters, for example COBADEFFXXX (REQ-016, attribute 16). */
class ValidBic implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $bic = strtoupper(preg_replace('/\s+/', '', (string) $value));

        if (! in_array(strlen($bic), [8, 11], true)) {
            $fail('The BIC must have 8 or 11 characters, for example COBADEFFXXX.');
        } elseif (! preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic)) {
            $fail('The BIC is not valid, for example COBADEFFXXX.');
        }
    }
}
