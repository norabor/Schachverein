<?php

namespace App\Http\Resources;

use App\Enums\FeeCategoryKey;
use App\Models\MemberFee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MemberFee */
class FeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'member' => $this->whenLoaded('member', fn () => [
                'id' => $this->member->id,
                'member_number' => $this->member->member_number,
                'name' => $this->member->fullName(),
            ]),
            'year' => $this->feeYear->year,
            'year_status' => $this->feeYear->status->value,
            'category' => $this->category_key,
            'category_name' => $this->category_key ? FeeCategoryKey::tryFrom($this->category_key)?->label() : null,
            'calculated_cents' => $this->calculated_cents,
            'amount_cents' => $this->amount_cents,
            'paid_cents' => $this->paid_cents,
            'open_cents' => $this->openCents(),
            'status' => $this->status->value,
            'is_manual' => $this->is_manual,
            'manual_reason' => $this->manual_reason,
            'breakdown' => $this->breakdown ?? [],
            'hints' => $this->hints ?? [],
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($p) => [
                'id' => $p->id,
                'paid_on' => $p->paid_on->toDateString(),
                'amount_cents' => $p->amount_cents,
                'method' => $p->method->value,
                'note' => $p->note,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
