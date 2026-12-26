<?php

namespace App\Rules;

use App\Support\Iban;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidIban implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The IBAN is not valid.');

            return;
        }

        if ($error = Iban::error($value)) {
            $fail($error);
        }
    }
}
