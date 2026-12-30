<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Officer accounts, managed by the administrator (REQ-013).
 */
class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', ['users' => User::orderByRaw('disabled_at is not null')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('users.create', ['user' => new User(['role' => Role::BoardMember])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        $user = User::create([...$data, 'email' => mb_strtolower($data['email'])]);
        AuditLog::record('user.created', $user, ['name', 'email', 'role']);

        return redirect()->route('users.index')
            ->with('status', __('Account for :name created. Give them the password; they set up two-factor sign-in when they first sign in.', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        return view('users.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
        ]);

        if ($data['role'] !== Role::Administrator->value && $this->isLastActiveAdministrator($user)) {
            return back()->withInput()->withErrors(['role' => __('The club needs at least one active administrator.')]);
        }

        $user->fill([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'role' => $data['role'],
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $changed = array_keys($user->getDirty());
        $user->save();
        if ($changed !== []) {
            AuditLog::record('user.updated', $user, $changed);
        }

        return redirect()->route('users.index')->with('status', __('Account of :name saved.', ['name' => $user->name]));
    }

    public function disable(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('You cannot disable your own account.')]);
        }

        if ($this->isLastActiveAdministrator($user)) {
            return back()->withErrors(['user' => __('The club needs at least one active administrator.')]);
        }

        $user->forceFill(['disabled_at' => now(), 'remember_token' => null])->save();
        AuditLog::record('user.disabled', $user);

        return back()->with('status', __('Account of :name disabled. They can no longer sign in.', ['name' => $user->name]));
    }

    public function enable(User $user): RedirectResponse
    {
        $user->forceFill(['disabled_at' => null])->save();
        AuditLog::record('user.enabled', $user);

        return back()->with('status', __('Account of :name enabled again.', ['name' => $user->name]));
    }

    /** For an officer who lost their phone: they set up two-factor sign-in again at the next sign-in. */
    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        AuditLog::record('user.two_factor_reset', $user);

        return back()->with('status', __('Two-factor sign-in of :name was reset. They set it up again when they next sign in.', ['name' => $user->name]));
    }

    private function isLastActiveAdministrator(User $user): bool
    {
        return $user->role === Role::Administrator
            && $user->disabled_at === null
            && User::where('role', Role::Administrator)->whereNull('disabled_at')->count() <= 1;
    }
}
