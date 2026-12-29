<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (! preg_match('/^\+?[0-9 ()\/\-.]+$/', (string) $value) || strlen($digits) < 5 || strlen($digits) > 17) {
            $fail('Bitte eine Telefonnummer angeben, zum Beispiel 0228 123456 oder +49 228 123456.');
        }
    }
}
