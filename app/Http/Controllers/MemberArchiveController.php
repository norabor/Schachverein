<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Archive a member who leaves, or undo it (REQ-002). Archived members keep
 * all their data and their member number.
 */
class MemberArchiveController extends Controller
{
    public function store(Request $request, Member $member): RedirectResponse
    {
        $rules = ['leave_date' => ['required', 'date']];
        if ($member->entry_date !== null) {
            $rules['leave_date'][] = 'after_or_equal:'.$member->entry_date->toDateString();
        }

        $data = $request->validate($rules, [
            'leave_date.required' => 'Please enter the date of leave.',
            'leave_date.after_or_equal' => 'The date of leave cannot be before the date of entry.',
        ]);

        $member->forceFill(['leave_date' => $data['leave_date'], 'updated_by' => $request->user()->id])->save();
        AuditLog::record('member.archived', $member, ['leave_date']);

        return redirect()->route('members.show', $member)
            ->with('status', __('The member was archived. Find them with the "Archived" filter.'));
    }

    public function destroy(Request $request, Member $member): RedirectResponse
    {
        $member->forceFill(['leave_date' => null, 'updated_by' => $request->user()->id])->save();
        AuditLog::record('member.reactivated', $member, ['leave_date']);

        return redirect()->route('members.show', $member)->with('status', __('The member is active again.'));
    }
}
