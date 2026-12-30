<?php

namespace App\Rules;

use App\Support\Countries;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidZip implements ValidationRule
{
    public function __construct(private ?string $country) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        if (mb_strlen($value) > 20) {
            $fail('Die Postleitzahl ist zu lang.');

            return;
        }
        $pattern = Countries::ZIP_PATTERNS[$this->country ?? ''] ?? null;
        if ($pattern && ! preg_match($pattern[0], $value)) {
            $fail('Die Postleitzahl passt nicht zum Land: erwartet sind '.$pattern[1].'.');
        }
    }
}
