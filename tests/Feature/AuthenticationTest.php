<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** REQ-013: sign-in with password and two-factor code, disabled accounts. */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_sign_in_page(): void
    {
        $this->get('/')->assertRedirect('/members');
        $this->get('/members')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_officer_with_two_factor_must_enter_a_code(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $user = User::factory()->create([
            'email' => 'kassenwart@example.com',
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->post('/login', ['email' => 'kassenwart@example.com', 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => $google2fa->getCurrentOtp($secret)])->assertRedirect('/members');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.login']);
    }

    public function test_officer_without_two_factor_must_set_it_up_first(): void
    {
        User::factory()->create(['email' => 'new@example.com']);

        $this->post('/login', ['email' => 'new@example.com', 'password' => 'password'])->assertRedirect('/members');
        $this->get('/members')->assertRedirect('/security');
        $this->get('/security')->assertOk()->assertSee('Set up two-factor sign-in');
    }

    public function test_two_factor_setup_shows_qr_code_and_can_be_confirmed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post('/user/two-factor-authentication')->assertRedirect();
        $user->refresh();
        $this->get('/security')->assertOk()->assertSee('<svg', false);

        $code = (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertRedirect();

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
        $this->get('/members')->assertOk();
    }

    public function test_disabled_accounts_cannot_sign_in(): void
    {
        User::factory()->withTwoFactor()->disabled()->create(['email' => 'former@example.com']);

        $this->post('/login', ['email' => 'former@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account has been disabled. Please ask the administrator.']);
        $this->assertGuest();
    }

    public function test_an_account_disabled_during_a_session_is_signed_out(): void
    {
        $user = $this->signIn();
        $this->get('/members')->assertOk();

        $user->forceFill(['disabled_at' => now()])->save();

        $this->get('/members')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_there_is_no_self_registration(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_board_members_cannot_reach_administrator_pages(): void
    {
        $this->signIn(Role::BoardMember);

        $this->get('/users')->assertForbidden();
        $this->get('/import')->assertForbidden();
        $this->get('/audit-log')->assertForbidden();
    }

    public function test_treasurers_cannot_reach_administrator_pages(): void
    {
        $this->signIn(Role::Treasurer);

        $this->get('/users')->assertForbidden();
        $this->get('/import')->assertForbidden();
        $this->get('/members')->assertOk();
    }
}
