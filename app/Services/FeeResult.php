<?php

namespace App\Services;

use App\Enums\FeeCategoryKey;

final class FeeResult
{
    /**
     * @param  list<array{text: string, amount_cents: int|null}>  $lines
     * @param  list<string>  $hints
     */
    public function __construct(
        public readonly FeeCategoryKey $category,
        public readonly int $months,
        public readonly int $discountMonths,
        public readonly int $amountCents,
        public readonly array $lines,
        public readonly array $hints,
    ) {}

    public function isChargeable(): bool
    {
        return $this->months > 0;
    }
}
