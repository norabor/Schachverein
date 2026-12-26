@php
    use App\Enums\Gender;
    use App\Support\Countries;
    use App\Support\Iban;

    $countries = Countries::options();
    $date = fn ($value) => $value?->format('Y-m-d');
    $bank = $member->bankAccount;
    $selectedNationalities = array_values(array_filter((array) old('nationalities', $nationalities)));
@endphp

@if ($errors->any())
    <div class="alert error" role="alert">
        <strong>The member was not saved.</strong> Please correct the highlighted fields.
    </div>
@endif

<p class="muted">Only the member number is required. Everything else can be added later.</p>

<fieldset class="card">
    <legend>Membership</legend>
    <div class="grid three">
        <x-field name="member_number" label="Member number" :value="$member->member_number" required maxlength="50"
                 :hint="$member->exists ? null : 'Next free number suggested; you can change it.'" />
        <x-field name="entry_date" label="Date of entry" type="date" :value="$date($member->entry_date)" />
        <x-field name="leave_date" label="Date of leave" type="date" :value="$date($member->leave_date)"
                 hint="Set when the member leaves. The member is then archived." />
    </div>
</fieldset>

<fieldset class="card">
    <legend>Person</legend>
    <div class="grid three">
        <x-field name="first_name" label="First name" :value="$member->first_name" maxlength="100" data-name-part />
        <x-field name="last_name" label="Last name" :value="$member->last_name" maxlength="100" data-name-part />
        <x-field name="birth_name" label="Birth name" :value="$member->birth_name" maxlength="100" hint="Only if different from the last name." />
        <x-field name="birth_date" label="Birth date" type="date" :value="$date($member->birth_date)" max="{{ now()->toDateString() }}" />
        <x-field name="place_of_birth" label="Place of birth" :value="$member->place_of_birth" />
        <x-field name="gender" label="Gender">
            <select id="f_gender" name="gender">
                <option value=""></option>
                @foreach (Gender::cases() as $gender)
                    <option value="{{ $gender->value }}" @selected(old('gender', $member->gender?->value) === $gender->value)>{{ ucfirst($gender->value) }}</option>
                @endforeach
            </select>
        </x-field>
    </div>

    <div @class(['field', 'invalid' => $errors->has('nationalities') || $errors->has('nationalities.*')]) data-nationalities>
        <label>Nationality</label>
        <div class="nationalities">
            @foreach ([...$selectedNationalities, ''] as $i => $code)
                <select name="nationalities[]" aria-label="Nationality {{ $i + 1 }}">
                    <option value=""></option>
                    @foreach ($countries as $value => $name)
                        <option value="{{ $value }}" @selected($code === $value)>{{ $name }}</option>
                    @endforeach
                </select>
            @endforeach
            <button type="button" class="link" data-add-nationality hidden>+ Add another nationality</button>
        </div>
        @foreach (array_unique(array_merge($errors->get('nationalities'), ...array_values($errors->get('nationalities.*')))) as $message)
            <small class="error">{{ $message }}</small>
        @endforeach
    </div>
</fieldset>

<fieldset class="card">
    <legend>Address</legend>
    <div class="grid three">
        <x-field name="street" label="Street and number" :value="$member->street" />
        <x-field name="zip_code" label="Zip code" :value="$member->zip_code" maxlength="20" />
        <x-field name="city" label="City" :value="$member->city" />
        <x-field name="country" label="Country">
            <select id="f_country" name="country">
                <option value=""></option>
                @foreach ($countries as $value => $name)
                    <option value="{{ $value }}" @selected(old('country', $member->country) === $value)>{{ $name }}</option>
                @endforeach
            </select>
        </x-field>
    </div>
</fieldset>

<fieldset class="card">
    <legend>Contact</legend>
    <div class="grid three">
        <x-field name="phone" label="Main phone" type="tel" :value="$member->phone" placeholder="+49 30 123456" />
        <x-field name="mobile_phone" label="Mobile phone" type="tel" :value="$member->mobile_phone" placeholder="+49 151 1234567" />
        <x-field name="email" label="Main email" type="email" :value="$member->email" />
    </div>
</fieldset>

<fieldset class="card">
    <legend>Parents</legend>
    @php($showMinorHint = $member->isMinor() && ! ($member->mother_name || $member->father_name || $member->mother_email || $member->father_email))
    <div class="alert warning" data-minor-hint @if (! $showMinorHint) hidden @endif>
        This member is under 18. Please add a parent's name or email if you have it. You can still save without.
    </div>
    <div class="grid two">
        <x-field name="mother_name" label="Name of mother" :value="$member->mother_name" data-parent />
        <x-field name="mother_email" label="Email of mother" type="email" :value="$member->mother_email" data-parent />
        <x-field name="father_name" label="Name of father" :value="$member->father_name" data-parent />
        <x-field name="father_email" label="Email of father" type="email" :value="$member->father_email" data-parent />
    </div>
</fieldset>

<fieldset class="card">
    <legend>Chess</legend>
    <div class="grid three">
        <x-field name="fide_id" label="FIDE ID" :value="$member->fide_id" inputmode="numeric" maxlength="10" />
        <x-field name="fide_nation" label="FIDE nation">
            <select id="f_fide_nation" name="fide_nation">
                <option value=""></option>
                @foreach (Countries::fideOptions() as $value => $name)
                    <option value="{{ $value }}" @selected(old('fide_nation', $member->fide_nation) === $value)>{{ $value }} – {{ $name }}</option>
                @endforeach
            </select>
        </x-field>
    </div>
</fieldset>

@can('manage-bank-details')
    <fieldset class="card" data-bank data-lookup-url="{{ route('bank-lookup') }}">
        <legend>Bank details</legend>
        <p class="muted">Stored encrypted. Only the treasurer and the administrator can see them; every view and change is logged.</p>
        <div class="grid two">
            <x-field name="iban" label="IBAN" :value="Iban::format($bank?->iban)" autocomplete="off" spellcheck="false" placeholder="DE89 3704 0044 0532 0130 00" />
            <x-field name="bic" label="BIC" :value="$bank?->bic" autocomplete="off" maxlength="11" hint="Filled in from the IBAN where possible." />
            <x-field name="bank_name" label="Bank name" :value="$bank?->bank_name" hint="Filled in from the IBAN where possible." />
            <x-field name="account_holder" label="Account holder" :value="$bank?->account_holder"
                     :data-holder-untouched="$bank?->account_holder ? null : '1'"
                     hint="The member's name unless someone else pays, for example a parent." />
        </div>
    </fieldset>
@endcan
