<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Audit;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

/**
 * Sign-in with password and two-factor code (REQ-013). The interface uses the
 * session cookie; other tools use personal API tokens created after sign-in.
 */
class AuthController extends Controller
{
    private const PENDING = 'login.pending_user_id';

    private const SETUP_SECRET = 'login.two_factor_secret';

    public function __construct(private Google2FA $google2fa) {}

    public function login(Request $request): JsonResponse
    {
        $this->requireSession($request);
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = 'login:'.strtolower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Zu viele Versuche. Bitte in '.RateLimiter::availableIn($key).' Sekunden erneut versuchen.']);
        }

        $user = User::where('email', strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->active) {
            RateLimiter::hit($key, 60);
            Audit::log('auth.failed', null, ['email' => strtolower($data['email'])]);
            throw ValidationException::withMessages(['email' => 'E-Mail-Adresse oder Passwort ist falsch, oder das Konto ist deaktiviert.']);
        }
        RateLimiter::clear($key);

        $request->session()->regenerate();
        $request->session()->put(self::PENDING, $user->id);
        $request->session()->forget(self::SETUP_SECRET);

        return response()->json([
            'status' => $user->hasTwoFactor() ? 'two_factor_required' : 'two_factor_setup_required',
        ]);
    }

    /** Starts the two-factor setup for an account that has none yet. */
    public function setup(Request $request): JsonResponse
    {
        $user = $this->pendingUser($request);
        if ($user->hasTwoFactor()) {
            throw ValidationException::withMessages(['code' => 'Die Zwei-Faktor-Anmeldung ist für dieses Konto schon eingerichtet.']);
        }
        $secret = $request->session()->get(self::SETUP_SECRET) ?? $this->google2fa->generateSecretKey(32);
        $request->session()->put(self::SETUP_SECRET, $secret);
        $url = $this->google2fa->getQRCodeUrl(config('club.name'), $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($url);

        return response()->json(['secret' => $secret, 'otpauth_url' => $url, 'qr_svg' => $svg]);
    }

    public function confirmSetup(Request $request): JsonResponse
    {
        $user = $this->pendingUser($request);
        $code = $request->validate(['code' => ['required', 'string']])['code'];
        $secret = $request->session()->get(self::SETUP_SECRET);
        if (! $secret || ! $this->google2fa->verifyKey($secret, preg_replace('/\s+/', '', $code))) {
            throw ValidationException::withMessages(['code' => 'Der Code stimmt nicht. Bitte den aktuellen Code aus der App eingeben.']);
        }
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        Audit::log('auth.two_factor_enabled', $user);

        return $this->completeLogin($request, $user);
    }

    public function verify(Request $request): JsonResponse
    {
        $user = $this->pendingUser($request);
        $code = $request->validate(['code' => ['required', 'string']])['code'];
        $key = 'two-factor:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Zu viele Versuche. Bitte später erneut versuchen.']);
        }
        if (! $user->hasTwoFactor() || ! $this->google2fa->verifyKey($user->two_factor_secret, preg_replace('/\s+/', '', $code))) {
            RateLimiter::hit($key, 60);
            Audit::log('auth.failed', $user, ['step' => 'two_factor']);
            throw ValidationException::withMessages(['code' => 'Der Code stimmt nicht.']);
        }
        RateLimiter::clear($key);

        return $this->completeLogin($request, $user);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($request->user()?->currentAccessToken() && method_exists($request->user()->currentAccessToken(), 'delete')) {
            $request->user()->currentAccessToken()->delete();
        }
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['status' => 'signed_out']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => (new UserResource($user))->resolve() + ['abilities' => $user->abilities()]]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'confirmed', self::passwordRule()],
        ], [], ['current_password' => 'Aktuelles Passwort', 'password' => 'Neues Passwort']);
        $request->user()->update(['password' => $data['password']]);
        Audit::log('auth.password_changed', $request->user());

        return response()->json(['status' => 'password_changed']);
    }

    public function tokens(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->tokens()->latest()->get()->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name,
            'last_used_at' => $t->last_used_at?->toIso8601String(), 'created_at' => $t->created_at->toIso8601String(),
        ])]);
    }

    public function createToken(Request $request): JsonResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:100']], [], ['name' => 'Name'])['name'];
        $token = $request->user()->createToken($name);
        Audit::log('auth.token_created', $request->user(), ['name' => $name]);

        return response()->json(['data' => ['id' => $token->accessToken->id, 'name' => $name, 'token' => $token->plainTextToken]], 201);
    }

    public function deleteToken(Request $request, int $id): JsonResponse
    {
        $request->user()->tokens()->whereKey($id)->delete();
        Audit::log('auth.token_deleted', $request->user(), ['token_id' => $id]);

        return response()->json(null, 204);
    }

    /** Strong password: at least 12 characters with upper and lower case, digits and symbols (REQ-013). */
    public static function passwordRule(): Password
    {
        return Password::min(12)->mixedCase()->numbers()->symbols();
    }

    /** Sign-in with session cookie only works from the website itself (SANCTUM_STATEFUL_DOMAINS). */
    private function requireSession(Request $request): void
    {
        if (! $request->hasSession()) {
            abort(response()->json(['message' => 'Die Anmeldung mit Passwort ist nur über die Website möglich. Programme melden sich mit einem API-Token an. Wenn dies die Website ist, bitte APP_URL oder SANCTUM_STATEFUL_DOMAINS prüfen.'], 400));
        }
    }

    private function pendingUser(Request $request): User
    {
        $this->requireSession($request);
        $user = User::find($request->session()->get(self::PENDING));
        if (! $user || ! $user->active) {
            abort(response()->json(['message' => 'Bitte zuerst mit E-Mail-Adresse und Passwort anmelden.'], 401));
        }

        return $user;
    }

    private function completeLogin(Request $request, User $user): JsonResponse
    {
        $request->session()->forget([self::PENDING, self::SETUP_SECRET]);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::log('auth.login', $user);

        return response()->json(['status' => 'signed_in', 'data' => (new UserResource($user))->resolve() + ['abilities' => $user->abilities()]]);
    }
}
