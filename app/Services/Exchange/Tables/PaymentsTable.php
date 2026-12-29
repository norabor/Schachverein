<?php

namespace App\Services\Exchange\Tables;

use App\Enums\PaymentMethod;
use App\Models\MemberFee;
use App\Models\Payment;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;
use Illuminate\Validation\Rule;

class PaymentsTable extends ExchangeTable
{
    public function name(): string
    {
        return 'payments';
    }

    public function label(): string
    {
        return 'Zahlungen';
    }

    public function key(array $row): ?string
    {
        return isset($row['id']) ? (string) $row['id'] : null;
    }

    public function exists(array $row): bool
    {
        return isset($row['id']) && Payment::whereKey($row['id'])->exists();
    }

    public function rows(): iterable
    {
        foreach (Payment::with('fee.member', 'fee.feeYear')->orderBy('id')->cursor() as $p) {
            yield [
                'id' => $p->id,
                'member_number' => $p->fee->member->member_number,
                'year' => $p->fee->feeYear->year,
                'paid_on' => $p->paid_on->toDateString(),
                'amount_cents' => $p->amount_cents,
                'method' => $p->method->value,
                'note' => $p->note,
            ];
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $clean = validator($row, [
            'id' => ['required', 'integer', 'min:1'],
            'member_number' => ['required', 'string'],
            'year' => ['required', 'integer'],
            'paid_on' => ['required', 'date_format:Y-m-d'],
            'amount_cents' => ['required', 'integer', 'not_in:0'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string'],
        ])->validate();
        if (! $this->fee($clean) && ! $context->has('member_fees', $clean['member_number'].'/'.$clean['year'])) {
            $this->fail('year', 'Für dieses Mitglied gibt es in diesem Jahr keinen Beitrag.');
        }

        return $clean;
    }

    private function fee(array $clean): ?MemberFee
    {
        return MemberFee::whereHas('member', fn ($q) => $q->where('member_number', $clean['member_number']))
            ->whereHas('feeYear', fn ($q) => $q->where('year', $clean['year']))->first();
    }

    public function save(array $clean, bool $exists): void
    {
        $fee = $this->fee($clean);
        $payment = Payment::findOrNew($clean['id']);
        $payment->id = $clean['id'];
        $payment->fill([
            'member_fee_id' => $fee->id, 'paid_on' => $clean['paid_on'], 'amount_cents' => $clean['amount_cents'],
            'method' => $clean['method'], 'note' => $clean['note'] ?? null,
        ])->save();
        $fee->refreshPaymentStatus();
    }
}
