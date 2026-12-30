<?php

namespace App\Services\Exchange\Tables;

use App\Http\Resources\MemberResource;
use App\Models\FamilyGroup;
use App\Models\Member;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;
use App\Services\MemberRules;
use App\Services\MemberService;
use Illuminate\Support\Arr;

class MembersTable extends ExchangeTable
{
    /** Values computed from other data; exported for reading, ignored on import. */
    public const DERIVED = ['id', 'age', 'payment_method', 'mandate_reference', 'mandate_signed_on', 'status',
        'family_group', 'open_cents', 'hints', 'created_at', 'updated_at', 'anonymised_at'];

    public function name(): string
    {
        return 'members';
    }

    public function label(): string
    {
        return 'Mitglieder';
    }

    public function key(array $row): ?string
    {
        $n = trim((string) ($row['member_number'] ?? ''));

        return $n === '' ? null : $n;
    }

    public function exists(array $row): bool
    {
        return ($key = $this->key($row)) !== null && Member::where('member_number', $key)->exists();
    }

    public function rows(): iterable
    {
        foreach (Member::with(['nationalities', 'activeMandate', 'familyGroup'])->orderBy('member_number')->cursor() as $m) {
            yield MemberResource::values($m);
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $row = Arr::except($row, self::DERIVED);
        $existing = ($key = $this->key($row)) ? Member::where('member_number', $key)->first() : null;
        $groupId = $row['family_group_id'] ?? null;
        if ($groupId !== null && $groupId !== '' && $context->has('family_groups', (string) $groupId)
            && ! FamilyGroup::whereKey($groupId)->exists()) {
            // The family group is created earlier in the same import.
            $pendingGroup = $groupId;
            unset($row['family_group_id']);
        }
        $clean = MemberRules::validate($row, $existing, partial: $existing !== null);
        if (isset($pendingGroup)) {
            $clean['family_group_id'] = (int) $pendingGroup;
        }

        return $clean;
    }

    public function save(array $clean, bool $exists): void
    {
        $service = app(MemberService::class);
        $member = Member::where('member_number', $clean['member_number'])->first();
        $member ? $service->update($member, $clean) : $service->create($clean);
    }
}
