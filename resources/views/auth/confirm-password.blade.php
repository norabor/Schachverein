<x-layouts.app title="Confirm password" :narrow="true">
    <div class="card auth">
        <h1>Confirm your password</h1>
        <p class="muted">Please enter your password again to continue.</p>
        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf
            <x-field name="password" label="Password" type="password" autocomplete="current-password" autofocus required />
            <div class="actions"><button type="submit" class="primary">Confirm</button></div>
        </form>
    </div>
</x-layouts.app>
