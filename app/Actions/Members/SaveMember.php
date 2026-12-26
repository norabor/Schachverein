<?php

namespace App\Actions\Members;

use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\Member;
use App\Models\RetiredMemberNumber;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Store validated member data, including nationalities and, for users with
 * bank access, bank details. Writes the audit log (REQ-006).
 */
class SaveMember
{
    /**
     * @param  array<string, mixed>  $data  validated data
     */
    public function __invoke(Member $member, array $data, User $user, bool $withBank, string $createdAction = 'member.created'): Member
    {
        return DB::transaction(function () use ($member, $data, $user, $withBank, $createdAction) {
            $isNew = ! $member->exists;
            $oldNumber = $member->getOriginal('member_number');

            $member->fill(array_intersect_key($data, array_flip(MemberRules::MEMBER_FIELDS)));
            if (! array_key_exists('country', $data) && $isNew) {
                $member->country = 'DE';
            }
            $member->updated_by = $user->id;
            if ($isNew) {
                $member->created_by = $user->id;
            }

            $changed = array_values(array_diff(array_keys($member->getDirty()), ['updated_by', 'created_by']));
            $member->save();

            if (! $isNew && $oldNumber !== null && $oldNumber !== $member->member_number) {
                RetiredMemberNumber::firstOrCreate(['member_number' => $oldNumber], ['member_id' => $member->id]);
                $member->retiredNumbers()->where('member_number', $member->member_number)->delete();
            }

            if (array_key_exists('nationalities', $data)) {
                $codes = $data['nationalities'] ?? [];
                $existing = $member->nationalities()->pluck('country_code')->all();
                if ($codes != $existing) {
                    $member->nationalities()->whereNotIn('country_code', $codes)->delete();
                    foreach (array_diff($codes, $existing) as $code) {
                        $member->nationalities()->create(['country_code' => $code]);
                    }
                    $changed[] = 'nationalities';
                }
                $member->unsetRelation('nationalities');
            }

            if ($isNew) {
                AuditLog::record($createdAction, $member);
            } elseif ($changed !== []) {
                AuditLog::record('member.updated', $member, $changed);
            }

            if ($withBank) {
                $this->saveBankDetails($member, $data, $user, $isNew);
            }

            return $member;
        });
    }

    /** @param  array<string, mixed>  $data */
    private function saveBankDetails(Member $member, array $data, User $user, bool $isNewMember): void
    {
        $values = array_intersect_key($data, array_flip(MemberRules::BANK_FIELDS));
        $account = $member->bankAccount()->firstOrNew();

        if (! $account->exists && array_filter($values) === []) {
            return;
        }

        // Suggest BIC and bank name from the IBAN where they were left empty (REQ-005).
        if (! empty($values['iban']) && (empty($values['bic']) || empty($values['bank_name']))
            && ($bank = Bank::forIban($values['iban']))) {
            $values['bic'] = $values['bic'] ?? $bank->bic;
            $values['bank_name'] = $values['bank_name'] ?? $bank->name;
        }

        // The account holder defaults to the member's name (REQ-016).
        if (! $account->exists && empty($values['account_holder']) && ! empty($values['iban'])) {
            $values['account_holder'] = $member->fullName() ?: null;
        }

        $account->fill($values);
        $account->updated_by = $user->id;
        $changed = array_values(array_diff(array_keys($account->getDirty()), ['updated_by', 'member_id']));

        if ($changed === []) {
            return;
        }

        $created = ! $account->exists;
        $account->save();

        AuditLog::record($created ? 'bank_details.created' : 'bank_details.updated', $member, $changed);
    }
}
