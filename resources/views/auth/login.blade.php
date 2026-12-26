<x-layouts.app title="Sign in" :narrow="true">
    <div class="card auth">
        <h1>♞ {{ config('app.name') }}</h1>
        <p class="muted">Sign in with your officer account.</p>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="username" autofocus required />
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <label class="checkbox"><input type="checkbox" name="remember"> Stay signed in on this device</label>
            <div class="actions">
                <button type="submit" class="primary">Sign in</button>
                <a href="{{ route('password.request') }}">Forgot your password?</a>
            </div>
        </form>
    </div>
</x-layouts.app>
