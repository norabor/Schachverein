<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

/** A date of leave is always the last day of a month (REQ-020). */
class LastDayOfMonth implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $date = Carbon::parse($value);
        } catch (\Throwable) {
            return;
        }
        if (! $date->isLastOfMonth()) {
            $fail('Das Austrittsdatum muss der letzte Tag eines Monats sein, normalerweise der 31. Dezember.');
        }
    }
}
