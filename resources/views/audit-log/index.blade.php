@php
    $labels = [
        'auth.login' => 'Signed in',
        'member.created' => 'Member added',
        'member.imported' => 'Member imported',
        'member.updated' => 'Member changed',
        'member.archived' => 'Member archived',
        'member.reactivated' => 'Member made active again',
        'bank_details.viewed' => 'Bank details viewed',
        'bank_details.created' => 'Bank details added',
        'bank_details.updated' => 'Bank details changed',
        'user.created' => 'Account created',
        'user.updated' => 'Account changed',
        'user.disabled' => 'Account disabled',
        'user.enabled' => 'Account enabled',
        'user.two_factor_reset' => 'Two-factor reset',
    ];
@endphp
<x-layouts.app title="Audit log">
    <h1>Audit log</h1>
    <p class="muted">Who viewed or changed what, and when. Values themselves, such as an IBAN, are never logged, only the names of the changed fields.</p>

    <form method="GET" class="filters">
        <select name="action" aria-label="Filter">
            <option value="">All entries</option>
            <option value="bank_details" @selected($action === 'bank_details')>Bank details</option>
            <option value="member" @selected($action === 'member')>Members</option>
            <option value="user" @selected($action === 'user')>Accounts</option>
            <option value="auth" @selected($action === 'auth')>Sign-ins</option>
        </select>
        <button type="submit">Filter</button>
    </form>

    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Time</th><th>Officer</th><th>Action</th><th>Concerns</th><th>Fields</th><th>IP address</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->timezone(config('app.display_timezone'))->format('d.m.Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? '—' }}</td>
                        <td>{{ $labels[$log->action] ?? $log->action }}</td>
                        <td>
                            @if ($log->auditable instanceof \App\Models\Member)
                                <a href="{{ route('members.show', $log->auditable) }}">{{ $log->auditable->fullName() ?: $log->auditable->member_number }}</a>
                            @elseif ($log->auditable instanceof \App\Models\User)
                                {{ $log->auditable->name }}
                            @endif
                        </td>
                        <td>{{ implode(', ', $log->changed_fields ?? []) }}</td>
                        <td class="muted">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No entries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</x-layouts.app>
