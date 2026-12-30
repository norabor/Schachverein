<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
    @auth
        <header class="topbar">
            <a class="brand" href="{{ route('members.index') }}">♞ {{ config('app.name') }}</a>
            <nav>
                <a href="{{ route('members.index') }}" @class(['active' => request()->routeIs('members.*')])>Members</a>
                @can('administer')
                    <a href="{{ route('import.create') }}" @class(['active' => request()->routeIs('import.*')])>Import</a>
                    <a href="{{ route('users.index') }}" @class(['active' => request()->routeIs('users.*')])>Accounts</a>
                    <a href="{{ route('audit-log.index') }}" @class(['active' => request()->routeIs('audit-log.*')])>Audit log</a>
                @endcan
            </nav>
            <div class="account">
                <a href="{{ route('security.show') }}" @class(['active' => request()->routeIs('security.*')]) title="Password and two-factor sign-in">
                    {{ auth()->user()->name }} <span class="muted">({{ auth()->user()->role->label() }})</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link">Sign out</button>
                </form>
            </div>
        </header>
    @endauth

    <main @class(['container', 'narrow' => $narrow ?? false])>
        @if (session('status'))
            <div class="alert success" role="status">{{ [
                'two-factor-authentication-enabled' => 'Scan the QR code with your authenticator app, then enter the code it shows.',
                'two-factor-authentication-confirmed' => 'Two-factor sign-in is set up. Keep your recovery codes in a safe place.',
                'recovery-codes-generated' => 'New recovery codes were created. The old ones no longer work.',
                'password-updated' => 'Your password was changed.',
            ][session('status')] ?? session('status') }}</div>
        @endif
        @if (session('warning'))
            <div class="alert warning" role="alert">{{ session('warning') }}</div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
