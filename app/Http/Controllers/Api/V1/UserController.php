<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Officer accounts and roles (REQ-013). */
class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('accounts.manage');

        return response()->json(['data' => UserResource::collection(User::orderBy('name')->get())->resolve()]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('accounts.manage');
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', AuthController::passwordRule()],
        ], ['email.unique' => 'Für diese E-Mail-Adresse gibt es schon ein Konto.'], $this->names());
        $user = User::create($data + ['active' => true]);
        Audit::log('account.created', $user, ['email' => $user->email, 'role' => $user->role->value]);

        return response()->json(['data' => (new UserResource($user))->resolve()], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('accounts.manage');
        if ($request->has('email')) {
            $request->merge(['email' => strtolower((string) $request->input('email'))]);
        }
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['sometimes', Rule::enum(Role::class)],
            'active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', AuthController::passwordRule()],
        ], [], $this->names());
        if ($user->is($request->user()) && (isset($data['role']) && $data['role'] !== Role::Admin->value || ($data['active'] ?? true) === false)) {
            throw ValidationException::withMessages(['role' => 'Das eigene Konto kann weder deaktiviert noch herabgestuft werden.']);
        }
        $user->update($data);
        if (($data['active'] ?? true) === false) {
            $user->tokens()->delete();
        }
        Audit::log('account.updated', $user, ['fields' => array_keys($data)]);

        return response()->json(['data' => (new UserResource($user))->resolve()]);
    }

    /** Removes the two-factor setup, so the officer sets it up again at the next sign-in. */
    public function resetTwoFactor(User $user): JsonResponse
    {
        $this->authorize('accounts.manage');
        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        Audit::log('account.two_factor_reset', $user);

        return response()->json(['data' => (new UserResource($user))->resolve()]);
    }

    private function names(): array
    {
        return ['name' => 'Name', 'email' => 'E-Mail', 'role' => 'Rolle', 'password' => 'Passwort', 'active' => 'Aktiv'];
    }
}
