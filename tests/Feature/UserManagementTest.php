<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REQ-013: the administrator gives officers accounts and roles. */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_creates_an_account_with_a_role(): void
    {
        $this->signIn(Role::Administrator);

        $this->post('/users', [
            'name' => 'Karl Kasse',
            'email' => 'Karl@Example.com',
            'role' => 'treasurer',
            'password' => 'Sicheres-Passwort-2027',
            'password_confirmation' => 'Sicheres-Passwort-2027',
        ])->assertRedirect('/users');

        $user = User::where('email', 'karl@example.com')->first();
        $this->assertSame(Role::Treasurer, $user->role);
        $this->assertFalse($user->hasEnabledTwoFactorAuthentication());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'auditable_id' => $user->id]);
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $this->signIn(Role::Administrator);

        $this->post('/users', [
            'name' => 'Weak', 'email' => 'weak@example.com', 'role' => 'board_member',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
    }

    public function test_administrator_disables_and_enables_an_account(): void
    {
        $this->signIn(Role::Administrator);
        $officer = User::factory()->create();

        $this->post("/users/{$officer->id}/disable")->assertRedirect();
        $this->assertTrue($officer->fresh()->isDisabled());

        $this->post("/users/{$officer->id}/enable")->assertRedirect();
        $this->assertFalse($officer->fresh()->isDisabled());
    }

    public function test_administrator_cannot_lock_the_club_out(): void
    {
        $admin = $this->signIn(Role::Administrator);

        $this->post("/users/{$admin->id}/disable")->assertSessionHasErrors('user');
        $this->assertFalse($admin->fresh()->isDisabled());

        $this->put("/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'board_member'])
            ->assertSessionHasErrors('role');
        $this->assertSame(Role::Administrator, $admin->fresh()->role);
    }

    public function test_administrator_changes_a_role_and_resets_two_factor(): void
    {
        $this->signIn(Role::Administrator);
        $officer = User::factory()->withTwoFactor()->create();

        $this->put("/users/{$officer->id}", ['name' => $officer->name, 'email' => $officer->email, 'role' => 'treasurer'])
            ->assertRedirect('/users');
        $this->assertSame(Role::Treasurer, $officer->fresh()->role);

        $this->post("/users/{$officer->id}/reset-two-factor")->assertRedirect();
        $this->assertFalse($officer->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_accounts_page_lists_officers(): void
    {
        $this->signIn(Role::Administrator, ['name' => 'Ada Admin']);
        User::factory()->create(['name' => 'Bea Board']);

        $this->get('/users')->assertOk()->assertSee('Ada Admin')->assertSee('Bea Board')->assertSee('Not set up');
    }
}
