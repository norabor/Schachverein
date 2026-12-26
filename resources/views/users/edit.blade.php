<x-layouts.app :title="'Edit '.$user->name">
    <div class="page-head"><h1>Edit account of {{ $user->name }}</h1><a href="{{ route('users.index') }}">Back</a></div>
    <form method="POST" action="{{ route('users.update', $user) }}" class="card">
        @csrf
        @method('PUT')
        @include('users._form')
        <div class="actions"><button type="submit" class="primary">Save</button></div>
    </form>
</x-layouts.app>
