<x-layouts.app title="Choose a new password" :narrow="true">
    <div class="card auth">
        <h1>Choose a new password</h1>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-field name="email" label="Email" type="email" :value="$request->email" required />
            <x-field name="password" label="New password" type="password" autocomplete="new-password" required
                     hint="At least 12 characters with upper and lower case letters and a number." />
            <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" required />
            <div class="actions"><button type="submit" class="primary">Save password</button></div>
        </form>
    </div>
</x-layouts.app>
