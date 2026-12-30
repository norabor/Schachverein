<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Phone numbers, national or international, for example +49 30 123456 (REQ-016). */
class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = trim((string) $value);
        $digits = preg_replace('/\D/', '', $value);

        if (! preg_match('/^\+?[0-9(][0-9 ()\/.\-]*$/', $value) || strlen($digits) < 4 || strlen($digits) > 15) {
            $fail('The :attribute is not a valid phone number, for example +49 30 123456.');
        }
    }
}
