<x-layouts.app title="Add account">
    <div class="page-head"><h1>Add officer account</h1><a href="{{ route('users.index') }}">Back</a></div>
    <form method="POST" action="{{ route('users.store') }}" class="card">
        @csrf
        @include('users._form')
        <p class="muted">Give the officer the initial password in person or by phone. At the first sign-in they set up two-factor sign-in and can change the password.</p>
        <div class="actions"><button type="submit" class="primary">Create account</button></div>
    </form>
</x-layouts.app>
