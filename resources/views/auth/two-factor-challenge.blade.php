<x-layouts.app title="Two-factor sign-in" :narrow="true">
    <div class="card auth">
        <h1>Two-factor sign-in</h1>

        <form method="POST" action="{{ route('two-factor.login') }}" id="code-form">
            @csrf
            <p class="muted">Enter the 6-digit code from your authenticator app.</p>
            <x-field name="code" label="Code" inputmode="numeric" autocomplete="one-time-code" autofocus />
            <div class="actions">
                <button type="submit" class="primary">Sign in</button>
            </div>
        </form>

        <details @if ($errors->has('recovery_code')) open @endif>
            <summary>Lost your phone? Use a recovery code</summary>
            <form method="POST" action="{{ route('two-factor.login') }}">
                @csrf
                <x-field name="recovery_code" label="Recovery code" autocomplete="off" />
                <div class="actions"><button type="submit">Sign in with recovery code</button></div>
            </form>
        </details>
    </div>
</x-layouts.app>
