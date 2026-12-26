@php
    $sortLink = function (string $column, string $label) use ($sort, $direction) {
        $next = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $next, 'page' => null]);
        $arrow = $sort === $column ? ($direction === 'asc' ? ' ▲' : ' ▼') : '';

        return '<a href="'.e($url).'">'.e($label).$arrow.'</a>';
    };
@endphp
<x-layouts.app title="Members">
    <div class="page-head">
        <h1>Members</h1>
        <a class="button primary" href="{{ route('members.create') }}">Add member</a>
    </div>

    <form method="GET" action="{{ route('members.index') }}" class="filters">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search by name or member number" aria-label="Search" autofocus>
        <select name="status" aria-label="Status">
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="archived" @selected($status === 'archived')>Archived</option>
            <option value="all" @selected($status === 'all')>All</option>
        </select>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit">Search</button>
        @if ($search !== '' || $status !== 'active')
            <a href="{{ route('members.index') }}">Reset</a>
        @endif
    </form>

    <p class="muted">{{ $members->total() }} {{ Str::plural('member', $members->total()) }}</p>

    @if ($members->isEmpty())
        <div class="card empty">No members found.</div>
    @else
        <div class="table-wrap">
            <table class="list">
                <thead>
                    <tr>
                        <th>{!! $sortLink('member_number', 'No.') !!}</th>
                        <th>{!! $sortLink('last_name', 'Last name') !!}</th>
                        <th>{!! $sortLink('first_name', 'First name') !!}</th>
                        <th>{!! $sortLink('birth_date', 'Birth date') !!}</th>
                        <th>City</th>
                        <th>{!! $sortLink('entry_date', 'Joined') !!}</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td><a href="{{ route('members.show', $member) }}">{{ $member->member_number }}</a></td>
                            <td><a href="{{ route('members.show', $member) }}">{{ $member->last_name }}</a></td>
                            <td>{{ $member->first_name }}</td>
                            <td>{{ $member->birth_date?->format('d.m.Y') }}</td>
                            <td>{{ $member->city }}</td>
                            <td>{{ $member->entry_date?->format('d.m.Y') }}</td>
                            <td>
                                @if ($member->isArchived())
                                    <span class="badge muted">Left {{ $member->leave_date->format('d.m.Y') }}</span>
                                @else
                                    <span class="badge ok">Active</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $members->links() }}
    @endif
</x-layouts.app>
