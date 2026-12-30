<?php

namespace App\Http\Controllers;

use App\Actions\Members\MemberRules;
use App\Actions\Members\SaveMember;
use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Member register (REQ-001 to REQ-006, REQ-016).
 */
class MemberController extends Controller
{
    /** Columns the list can be sorted by (REQ-003). */
    private const SORTS = [
        'last_name' => ['last_name', 'first_name'],
        'first_name' => ['first_name', 'last_name'],
        'member_number' => ['member_number'],
        'birth_date' => ['birth_date', 'last_name'],
        'entry_date' => ['entry_date', 'last_name'],
    ];

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['active', 'archived', 'all'], true) ? $request->query('status') : 'active';
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? $request->query('sort') : 'last_name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';
        $search = trim((string) $request->query('q'));

        $query = Member::query()->search($search);
        match ($status) {
            'active' => $query->active(),
            'archived' => $query->archived(),
            default => null,
        };

        foreach (self::SORTS[$sort] as $i => $column) {
            $query->orderBy($column, $i === 0 ? $direction : 'asc');
        }

        return view('members.index', [
            'members' => $query->paginate(50)->withQueryString(),
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $member = new Member(['member_number' => Member::suggestNextNumber(), 'country' => 'DE']);

        return view('members.create', ['member' => $member, 'nationalities' => []]);
    }

    public function store(Request $request, SaveMember $save): RedirectResponse
    {
        $withBank = Gate::allows('manage-bank-details');
        $data = $this->validated($request, null, $withBank);

        $member = $save(new Member, $data, $request->user(), $withBank);

        return $this->redirectAfterSave($member, __('Member :name was added.', ['name' => $this->displayName($member)]));
    }

    public function show(Member $member): View
    {
        $member->load(['nationalities', 'bankAccount', 'retiredNumbers']);
        $showBank = Gate::allows('manage-bank-details');

        if ($showBank && $member->bankAccount !== null) {
            AuditLog::record('bank_details.viewed', $member);
        }

        return view('members.show', ['member' => $member, 'showBank' => $showBank]);
    }

    public function edit(Member $member): View
    {
        $member->load(['nationalities', 'bankAccount']);

        if (Gate::allows('manage-bank-details') && $member->bankAccount !== null) {
            AuditLog::record('bank_details.viewed', $member);
        }

        return view('members.edit', ['member' => $member, 'nationalities' => $member->nationalityCodes()]);
    }

    public function update(Request $request, Member $member, SaveMember $save): RedirectResponse
    {
        $withBank = Gate::allows('manage-bank-details');
        $data = $this->validated($request, $member, $withBank);

        $save($member, $data, $request->user(), $withBank);

        return $this->redirectAfterSave($member, __('Changes saved.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Member $member, bool $withBank): array
    {
        $fields = array_merge(MemberRules::MEMBER_FIELDS, ['nationalities'], $withBank ? MemberRules::BANK_FIELDS : []);
        $input = MemberRules::normalize($request->only($fields));
        $input['nationalities'] ??= [];

        return Validator::make(
            $input,
            MemberRules::rules($member, $withBank, $input),
            MemberRules::messages(),
            MemberRules::attributes(),
        )->validate();
    }

    private function redirectAfterSave(Member $member, string $message): RedirectResponse
    {
        $redirect = redirect()->route('members.show', $member)->with('status', $message);

        // REQ-016: hint for minors without parent details; saving is still allowed.
        if ($member->isMinor() && ! $member->mother_name && ! $member->father_name
            && ! $member->mother_email && ! $member->father_email) {
            $redirect->with('warning', __('This member is under 18 and no parent name or email is recorded.'));
        }

        return $redirect;
    }

    private function displayName(Member $member): string
    {
        return $member->fullName() ?: $member->member_number;
    }
}
