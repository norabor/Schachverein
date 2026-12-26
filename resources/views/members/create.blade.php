<x-layouts.app title="Add member">
    <div class="page-head">
        <h1>Add member</h1>
        <a href="{{ route('members.index') }}">Back to list</a>
    </div>
    <form method="POST" action="{{ route('members.store') }}" novalidate>
        @csrf
        @include('members._form')
        <div class="actions sticky">
            <button type="submit" class="primary">Save member</button>
            <a href="{{ route('members.index') }}">Cancel</a>
        </div>
    </form>
</x-layouts.app>
