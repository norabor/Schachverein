<x-layouts.app title="Forgot password" :narrow="true">
    <div class="card auth">
        <h1>Forgot your password?</h1>
        <p class="muted">Enter your email address and we will send you a link to choose a new password.</p>
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <x-field name="email" label="Email" type="email" autofocus required />
            <div class="actions">
                <button type="submit" class="primary">Send link</button>
                <a href="{{ route('login') }}">Back to sign in</a>
            </div>
        </form>
    </div>
</x-layouts.app>
