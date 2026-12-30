<?php

namespace App\Http\Resources;

use App\Models\FeeYear;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FeeYear */
class FeeYearResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'year' => $this->year,
            'status' => $this->status->value,
            'child_max_age' => $this->child_max_age,
            'youth_max_age' => $this->youth_max_age,
            'bonn_pass_months' => $this->bonn_pass_months,
            'family_two_months' => $this->family_two_months,
            'family_three_months' => $this->family_three_months,
            'categories' => $this->categories->map(fn ($c) => [
                'key' => $c->key,
                'name' => $c->name,
                'yearly_cents' => $c->yearly_cents,
                'monthly_cents' => round($c->yearly_cents / 12, 2),
            ])->values(),
            'totals' => [
                'fees' => (int) $this->fees()->count(),
                'amount_cents' => (int) $this->fees()->sum('amount_cents'),
                'paid_cents' => (int) $this->fees()->sum('paid_cents'),
                'open_cents' => (int) $this->fees()->sum('amount_cents') - (int) $this->fees()->sum('paid_cents'),
                'manual' => (int) $this->fees()->where('is_manual', true)->count(),
            ],
            'calculated_at' => $this->calculated_at?->toIso8601String(),
            'billed_at' => $this->billed_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
        ];
    }
}
