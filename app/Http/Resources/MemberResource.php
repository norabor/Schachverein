<?php

namespace App\Http\Resources;

use App\Enums\PaymentMethod;
use App\Models\Member;
use App\Services\MemberColumns;
use App\Support\Countries;
use App\Support\Iban;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin Member */
class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return self::values($this->resource);
    }

    /** All attributes of a member as plain values, as used by the API and every download. */
    public static function values(Member $m): array
    {
        $age = $m->ageOn(Carbon::today());
        $mandate = $m->relationLoaded('activeMandate') ? $m->activeMandate : $m->activeMandate()->first();
        $minor = $age !== null && $age < 18;

        return [
            'id' => $m->id,
            'member_number' => $m->member_number,
            'first_name' => $m->first_name,
            'last_name' => $m->last_name,
            'birth_name' => $m->birth_name,
            'street' => $m->street,
            'zip' => $m->zip,
            'city' => $m->city,
            'country' => $m->country,
            'birth_date' => $m->birth_date?->toDateString(),
            'age' => $age,
            'place_of_birth' => $m->place_of_birth,
            'nationalities' => $m->nationalities->pluck('country')->sort()->values()->all(),
            'gender' => $m->gender?->value,
            'mother_name' => $m->mother_name,
            'father_name' => $m->father_name,
            'phone' => $m->phone,
            'mobile' => $m->mobile,
            'email' => $m->email,
            'email_mother' => $m->email_mother,
            'email_father' => $m->email_father,
            'iban' => $m->iban,
            'bic' => $m->bic,
            'bank_name' => $m->bank_name,
            'account_holder' => $m->account_holder,
            'payment_method' => $mandate ? PaymentMethod::Sepa->value : PaymentMethod::Transfer->value,
            'mandate_reference' => $mandate?->reference,
            'mandate_signed_on' => $mandate?->signed_on?->toDateString(),
            'entry_date' => $m->entry_date?->toDateString(),
            'leave_date' => $m->leave_date?->toDateString(),
            'status' => $m->isArchived() ? 'archived' : 'active',
            'fide_id' => $m->fide_id,
            'fide_nation' => $m->fide_nation,
            'membership_type' => $m->membership_type?->value,
            'reduced_reason' => $m->reduced_reason?->value,
            'reduced_valid_until' => $m->reduced_valid_until?->toDateString(),
            'bonn_pass' => (bool) $m->bonn_pass,
            'bonn_pass_valid_until' => $m->bonn_pass_valid_until?->toDateString(),
            'family_group_id' => $m->family_group_id,
            'family_group' => $m->familyGroup?->name,
            'open_cents' => isset($m->open_cents) ? (int) $m->open_cents : (int) $m->fees()->selectRaw('COALESCE(SUM(amount_cents - paid_cents),0) as o')->value('o'),
            'comments' => $m->comments,
            'anonymised_at' => $m->anonymised_at?->toIso8601String(),
            'hints' => array_values(array_filter([
                $minor && ! $m->mother_name && ! $m->father_name && ! $m->email_mother && ! $m->email_father
                    ? 'Minderjähriges Mitglied: es ist noch kein Elternteil mit Name oder E-Mail eingetragen.' : null,
            ])),
            'created_at' => $m->created_at?->toIso8601String(),
            'updated_at' => $m->updated_at?->toIso8601String(),
        ];
    }

    /** Display text of a column value for CSV and Excel downloads. */
    public static function display(string $column, mixed $value, array $row): string
    {
        if ($value === null) {
            return '';
        }

        return match ($column) {
            'nationalities' => implode(', ', array_map(fn ($c) => Countries::name($c), $value)),
            'country' => (string) Countries::name($value),
            'iban' => (string) Iban::format($value),
            'bonn_pass' => $value ? 'ja' : 'nein',
            'open_cents' => number_format($value / 100, 2, ',', ''),
            'birth_date', 'entry_date', 'leave_date', 'reduced_valid_until', 'bonn_pass_valid_until' => Carbon::parse($value)->format('d.m.Y'),
            default => (string) (MemberColumns::all()[$column]['options'][$value] ?? $value),
        };
    }
}
