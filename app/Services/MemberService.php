<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Payment;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class MemberService
{
    public function create(array $data): Member
    {
        $data = MemberRules::validate($data);

        return DB::transaction(function () use ($data) {
            $member = new Member(Arr::except($data, ['nationalities']));
            $member->country ??= config('club.default_country');
            if ($member->account_holder === null && $member->iban !== null) {
                $member->account_holder = $member->fullName() ?: null;
            }
            $member->save();
            $this->syncNationalities($member, $data['nationalities'] ?? []);

            Audit::log('member.created', $member, ['member_number' => $member->member_number]);
            if ($this->hasBankValues($member)) {
                Audit::log('bank.changed', $member, ['fields' => $this->filledBankFields($member)]);
            }

            return $member;
        });
    }

    public function update(Member $member, array $data): Member
    {
        $data = MemberRules::validate($data, $member, partial: true);

        return DB::transaction(function () use ($member, $data) {
            $member->fill(Arr::except($data, ['nationalities']));
            $changed = array_keys($member->getDirty());
            $bankChanged = array_values(array_intersect($changed, Member::BANK_FIELDS));
            $member->save();
            if (array_key_exists('nationalities', $data)) {
                $before = $member->nationalities()->pluck('country')->sort()->values()->all();
                $this->syncNationalities($member, $data['nationalities'] ?? []);
                $after = collect($data['nationalities'] ?? [])->sort()->values()->all();
                if ($before !== $after) {
                    $changed[] = 'nationalities';
                }
            }

            if ($changed) {
                Audit::log('member.updated', $member, ['fields' => array_values(array_diff($changed, ['updated_at']))]);
            }
            if ($bankChanged) {
                Audit::log('bank.changed', $member, ['fields' => $bankChanged]);
            }

            return $member;
        });
    }

    /** Archives a member with a date of leave, by default 31 December of this year (REQ-002, REQ-020). */
    public function archive(Member $member, ?string $leaveDate): Member
    {
        $leaveDate ??= Carbon::today()->endOfYear()->toDateString();

        return $this->update($member, ['leave_date' => $leaveDate]);
    }

    /**
     * Removes personal details but keeps what tax and accounting need:
     * member number, membership dates, membership type, fees and payments (REQ-014).
     */
    public function anonymise(Member $member): Member
    {
        return DB::transaction(function () use ($member) {
            foreach (Member::PERSONAL_FIELDS as $field) {
                $member->{$field} = null;
            }
            $member->bonn_pass = false;
            $member->family_group_id = null;
            $member->first_name = 'Anonymisiert';
            $member->anonymised_at = now();
            $member->save();
            $member->nationalities()->delete();
            $member->mandates()->update(['revoked_on' => DB::raw('COALESCE(revoked_on, signed_on)')]);
            $member->fees()->update(['breakdown' => null, 'hints' => null]);
            Payment::whereIn('member_fee_id', $member->fees()->pluck('id'))->update(['note' => null]);
            Audit::log('member.anonymised', $member, ['member_number' => $member->member_number]);

            return $member;
        });
    }

    /** Deletes a member and all their data; the number stays retired (REQ-014, REQ-016). */
    public function delete(Member $member): void
    {
        DB::transaction(function () use ($member) {
            DB::table('retired_member_numbers')->insertOrIgnore([
                'member_number' => $member->member_number,
                'retired_at' => now(),
            ]);
            $number = $member->member_number;
            $id = $member->id;
            $member->fees()->each(fn ($fee) => $fee->delete());
            $member->delete();
            AuditLog::where('subject_type', 'member')->where('subject_id', $id)->update(['details' => null]);
            Audit::log('member.deleted', null, ['member_number' => $number]);
        });
    }

    /** Suggests the next free member number: highest number in use or retired, plus one (REQ-016). */
    public function nextMemberNumber(): string
    {
        $numbers = Member::pluck('member_number')
            ->merge(DB::table('retired_member_numbers')->pluck('member_number'))
            ->filter(fn ($n) => ctype_digit((string) $n));
        if ($numbers->isEmpty()) {
            return '1';
        }
        $max = $numbers->max(fn ($n) => (int) $n);
        $width = $numbers->filter(fn ($n) => str_starts_with($n, '0'))->map(fn ($n) => strlen($n))->max() ?? 0;

        return str_pad((string) ($max + 1), $width, '0', STR_PAD_LEFT);
    }

    private function syncNationalities(Member $member, array $codes): void
    {
        $member->nationalities()->delete();
        foreach (array_unique($codes) as $code) {
            $member->nationalities()->create(['country' => $code]);
        }
        $member->unsetRelation('nationalities');
    }

    private function hasBankValues(Member $member): bool
    {
        return $this->filledBankFields($member) !== [];
    }

    private function filledBankFields(Member $member): array
    {
        return array_values(array_filter(Member::BANK_FIELDS, fn ($f) => $member->{$f} !== null));
    }
}
