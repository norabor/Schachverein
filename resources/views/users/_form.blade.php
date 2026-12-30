@php use App\Enums\Role; @endphp
<div class="grid two">
    <x-field name="name" label="Name" :value="$user->name" required />
    <x-field name="email" label="Email" type="email" :value="$user->email" required />
    <x-field name="role" label="Role" required>
        <select id="f_role" name="role">
            @foreach (Role::cases() as $role)
                <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
    </x-field>
    <div></div>
    <x-field name="password" :label="$user->exists ? 'New password (leave empty to keep)' : 'Initial password'" type="password" autocomplete="new-password"
             :required="! $user->exists" hint="At least 12 characters with upper and lower case letters and a number." />
    <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" :required="! $user->exists" />
</div>
