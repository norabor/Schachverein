<?php

namespace App\Services\Exchange\Tables;

use App\Enums\Role;
use App\Models\User;
use App\Services\Exchange\ExchangeTable;
use App\Services\Exchange\ImportContext;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Accounts and roles. Passwords and two-factor secrets are never exported (REQ-018). */
class UsersTable extends ExchangeTable
{
    public function name(): string
    {
        return 'users';
    }

    public function label(): string
    {
        return 'Konten und Rollen';
    }

    public function key(array $row): ?string
    {
        return isset($row['email']) ? strtolower((string) $row['email']) : null;
    }

    public function exists(array $row): bool
    {
        return ($key = $this->key($row)) !== null && User::where('email', $key)->exists();
    }

    public function rows(): iterable
    {
        foreach (User::orderBy('id')->get() as $u) {
            yield [
                'email' => $u->email, 'name' => $u->name, 'role' => $u->role->value, 'active' => $u->active,
                'two_factor_enabled' => $u->hasTwoFactor(), 'last_login_at' => $u->last_login_at?->toIso8601String(),
            ];
        }
    }

    public function validate(array $row, ImportContext $context): array
    {
        $row['email'] = $this->key($row);

        return validator($row, [
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:100'],
            'role' => ['required', Rule::enum(Role::class)],
            'active' => ['sometimes', 'boolean'],
        ])->validate();
    }

    public function save(array $clean, bool $exists): void
    {
        $user = User::where('email', $clean['email'])->first();
        if ($user) {
            if ($user->is(request()->user())) {
                unset($clean['role'], $clean['active']);
            }
            $user->update($clean);

            return;
        }
        // New accounts get a random password; the administrator sets a real one.
        User::create(['password' => Str::password(32)] + array_merge($clean, ['active' => false]));
    }
}
