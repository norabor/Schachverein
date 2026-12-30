@php
    use App\Support\Countries;
    use App\Support\Iban;

    $bank = $member->bankAccount;
    $rows = fn (array $items) => array_filter($items, fn ($v) => $v !== null && $v !== '');
@endphp
<x-layouts.app :title="$member->fullName() ?: 'Member '.$member->member_number">
    <div class="page-head">
        <div>
            <h1>{{ $member->fullName() ?: 'Member '.$member->member_number }}</h1>
            <p class="muted">
                Member number {{ $member->member_number }}
                @if ($member->isArchived())
                    · <span class="badge muted">Archived, left {{ $member->leave_date->format('d.m.Y') }}</span>
                @else
                    · <span class="badge ok">Active</span>
                @endif
            </p>
        </div>
        <div class="actions">
            <a class="button primary" href="{{ route('members.edit', $member) }}">Edit</a>
            <a href="{{ route('members.index') }}">Back to list</a>
        </div>
    </div>

    @if ($member->isMinor() && ! ($member->mother_name || $member->father_name || $member->mother_email || $member->father_email) && ! session('warning'))
        <div class="alert warning">This member is under 18 and no parent name or email is recorded.</div>
    @endif

    <div class="grid two">
        <section class="card">
            <h2>Person</h2>
            <dl>
                @forelse ($rows([
                    'First name' => $member->first_name,
                    'Last name' => $member->last_name,
                    'Birth name' => $member->birth_name,
                    'Birth date' => $member->birth_date ? $member->birth_date->format('d.m.Y').' (age '.$member->birth_date->age.')' : null,
                    'Place of birth' => $member->place_of_birth,
                    'Gender' => $member->gender ? ucfirst($member->gender->value) : null,
                    'Nationality' => $member->nationalities->map(fn ($n) => Countries::name($n->country_code))->implode(', '),
                ]) as $label => $value)
                    <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                @empty
                    <dd class="muted">None recorded.</dd>
                @endforelse
            </dl>
        </section>

        <section class="card">
            <h2>Address and contact</h2>
            <dl>
                @foreach ($rows([
                    'Street' => $member->street,
                    'City' => trim($member->zip_code.' '.$member->city),
                    'Country' => Countries::name($member->country),
                    'Main phone' => $member->phone,
                    'Mobile phone' => $member->mobile_phone,
                ]) as $label => $value)
                    <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                @endforeach
                @if ($member->email)
                    <dt>Main email</dt><dd><a href="mailto:{{ $member->email }}">{{ $member->email }}</a></dd>
                @endif
            </dl>
        </section>

        <section class="card">
            <h2>Parents</h2>
            <dl>
                @forelse ($rows([
                    'Mother' => $member->mother_name,
                    'Email of mother' => $member->mother_email,
                    'Father' => $member->father_name,
                    'Email of father' => $member->father_email,
                ]) as $label => $value)
                    <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                @empty
                    <dd class="muted">None recorded.</dd>
                @endforelse
            </dl>
        </section>

        <section class="card">
            <h2>Chess and membership</h2>
            <dl>
                @forelse ($rows([
                    'FIDE ID' => $member->fide_id,
                    'FIDE nation' => $member->fide_nation ? $member->fide_nation.' – '.(Countries::fideOptions()[$member->fide_nation] ?? '') : null,
                    'Date of entry' => $member->entry_date?->format('d.m.Y'),
                    'Date of leave' => $member->leave_date?->format('d.m.Y'),
                    'Earlier member numbers' => $member->retiredNumbers->pluck('member_number')->implode(', '),
                ]) as $label => $value)
                    <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                @empty
                    <dd class="muted">None recorded.</dd>
                @endforelse
            </dl>
        </section>

        <section class="card">
            <h2>Bank details</h2>
            @if ($bank === null || $bank->iban === null && $bank->bic === null && $bank->bank_name === null)
                <p class="muted">None recorded.</p>
            @elseif ($showBank)
                <dl>
                    @foreach ($rows([
                        'IBAN' => Iban::format($bank->iban),
                        'BIC' => $bank->bic,
                        'Bank' => $bank->bank_name,
                        'Account holder' => $bank->account_holder,
                    ]) as $label => $value)
                        <dt>{{ $label }}</dt><dd><code>{{ $value }}</code></dd>
                    @endforeach
                </dl>
                <p class="muted small">Your view of these details has been logged.</p>
            @else
                <dl>
                    <dt>IBAN</dt><dd><code>{{ $bank->maskedIban() ?? '—' }}</code></dd>
                </dl>
                <p class="muted small">Only the treasurer and the administrator can see the full bank details.</p>
            @endif
        </section>

        <section class="card">
            <h2>{{ $member->isArchived() ? 'Archived' : 'Archive member' }}</h2>
            @if ($member->isArchived())
                <p>This member left on {{ $member->leave_date->format('d.m.Y') }}. All data is kept.</p>
                <form method="POST" action="{{ route('members.reactivate', $member) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit">Make active again</button>
                </form>
            @else
                <p class="muted">When a member leaves, archive them with the date of leave. They then no longer appear in the active list, but all data is kept.</p>
                <form method="POST" action="{{ route('members.archive', $member) }}" class="inline-form">
                    @csrf
                    <x-field name="leave_date" label="Date of leave" type="date" :value="now()->toDateString()" required />
                    <button type="submit">Archive</button>
                </form>
            @endif
        </section>
    </div>
</x-layouts.app>
