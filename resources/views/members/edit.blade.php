<x-layouts.app :title="'Edit '.($member->fullName() ?: $member->member_number)">
    <div class="page-head">
        <h1>Edit {{ $member->fullName() ?: 'member '.$member->member_number }}</h1>
        <a href="{{ route('members.show', $member) }}">Back to member</a>
    </div>
    <form method="POST" action="{{ route('members.update', $member) }}" novalidate>
        @csrf
        @method('PUT')
        @include('members._form')
        <div class="actions sticky">
            <button type="submit" class="primary">Save changes</button>
            <a href="{{ route('members.show', $member) }}">Cancel</a>
        </div>
    </form>
</x-layouts.app>
