<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Sign in as an officer with two-factor sign-in set up. */
    protected function signIn(Role $role = Role::BoardMember, array $attributes = []): User
    {
        $user = User::factory()->withTwoFactor()->create(['role' => $role, ...$attributes]);
        $this->actingAs($user);

        return $user;
    }
}
