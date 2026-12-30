<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** REQ-013: password and two-factor sign-in, roles, disabled accounts, API tokens. */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $spa = ['Referer' => 'http://localhost/login', 'Accept' => 'application/json'];

    public function test_sign_in_requires_two_factor_setup_then_code(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $user = User::factory()->create(['email' => 'kasse@example.org', 'password' => 'Sehr-Geheim-123', 'role' => Role::Treasurer]);

        $this->postJson('/api/v1/auth/login', ['email' => 'kasse@example.org', 'password' => 'falsch'], $this->spa)->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => 'kasse@example.org', 'password' => 'Sehr-Geheim-123'], $this->spa)
            ->assertJsonPath('status', 'two_factor_setup_required');
        $this->getJson('/api/v1/auth/me', $this->spa)->assertUnauthorized();

        $secret = $this->getJson('/api/v1/auth/two-factor/setup', $this->spa)->assertOk()->json('secret');
        $this->postJson('/api/v1/auth/two-factor/setup', ['code' => '000000'], $this->spa)->assertUnprocessable();
        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->postJson('/api/v1/auth/two-factor/setup', ['code' => $code], $this->spa)->assertOk()->assertJsonPath('status', 'signed_in');
        $this->getJson('/api/v1/auth/me', $this->spa)->assertOk()->assertJsonPath('data.role', 'treasurer');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        $this->postJson('/api/v1/auth/logout', [], $this->spa)->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => 'kasse@example.org', 'password' => 'Sehr-Geheim-123'], $this->spa)
            ->assertJsonPath('status', 'two_factor_required');
        $this->postJson('/api/v1/auth/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)], $this->spa)->assertOk();
    }

    public function test_disabled_account_has_no_access(): void
    {
        $user = User::factory()->create(['active' => false]);
        $this->actingAs($user, 'sanctum');
        $this->getJson('/api/v1/members')->assertForbidden();
    }

    public function test_api_token_works_with_the_same_permissions(): void
    {
        $user = User::factory()->role(Role::Board)->create();
        $token = $user->createToken('Test')->plainTextToken;
        $this->getJson('/api/v1/members', ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->getJson('/api/v1/users', ['Authorization' => 'Bearer '.$token])->assertForbidden();
    }

    public function test_admin_manages_accounts_with_strong_passwords(): void
    {
        $this->actingAsRole(Role::Admin);
        $this->postJson('/api/v1/users', ['name' => 'Neu', 'email' => 'neu@example.org', 'role' => 'board', 'password' => 'kurz'])
            ->assertJsonValidationErrors('password');
        $id = $this->postJson('/api/v1/users', ['name' => 'Neu', 'email' => 'neu@example.org', 'role' => 'board', 'password' => 'Lang-Genug-2027'])
            ->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/users/$id", ['active' => false])->assertOk()->assertJsonPath('data.active', false);
    }

    public function test_only_admin_imports_and_manages(): void
    {
        $this->actingAsRole(Role::Treasurer);
        $this->getJson('/api/v1/users')->assertForbidden();
        $this->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->postJson('/api/v1/imports/json')->assertForbidden();
    }
}
