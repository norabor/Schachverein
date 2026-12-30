<x-layouts.app title="Accounts">
    <div class="page-head">
        <h1>Officer accounts</h1>
        <a class="button primary" href="{{ route('users.create') }}">Add account</a>
    </div>

    @error('user')
        <div class="alert error">{{ $message }}</div>
    @enderror

    <div class="card">
        <h2>Roles</h2>
        <ul class="plain">
            <li><strong>Administrator:</strong> everything, including accounts, import, audit log and full bank details.</li>
            <li><strong>Treasurer:</strong> members and full bank details.</li>
            <li><strong>Board member:</strong> members; sees bank details only as a masked IBAN.</li>
        </ul>
    </div>

    <div class="table-wrap">
        <table class="list">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Two-factor</th><th>Last sign-in</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr @class(['disabled' => $user->isDisabled()])>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role->label() }}</td>
                        <td>
                            @if ($user->hasEnabledTwoFactorAuthentication())
                                <span class="badge ok">On</span>
                            @else
                                <span class="badge warn">Not set up</span>
                            @endif
                        </td>
                        <td>{{ $user->last_login_at?->timezone(config('app.display_timezone'))->format('d.m.Y H:i') ?? '—' }}</td>
                        <td>{!! $user->isDisabled() ? '<span class="badge muted">Disabled</span>' : '<span class="badge ok">Active</span>' !!}</td>
                        <td class="row-actions">
                            <a href="{{ route('users.edit', $user) }}">Edit</a>
                            @if ($user->isDisabled())
                                <form method="POST" action="{{ route('users.enable', $user) }}">@csrf<button type="submit" class="link">Enable</button></form>
                            @elseif (! $user->is(auth()->user()))
                                <form method="POST" action="{{ route('users.disable', $user) }}" data-confirm="Disable the account of {{ $user->name }}? They can no longer sign in.">@csrf<button type="submit" class="link danger">Disable</button></form>
                            @endif
                            @if ($user->two_factor_secret && ! $user->is(auth()->user()))
                                <form method="POST" action="{{ route('users.reset-two-factor', $user) }}" data-confirm="Reset two-factor sign-in of {{ $user->name }}? They set it up again at their next sign-in.">@csrf<button type="submit" class="link">Reset two-factor</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
