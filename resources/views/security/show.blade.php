<x-layouts.app title="Security">
    <h1>Password and two-factor sign-in</h1>

    <section class="card">
        <h2>Two-factor sign-in</h2>

        @if ($user->hasEnabledTwoFactorAuthentication())
            <p><span class="badge ok">On</span> You sign in with your password and a code from your authenticator app.</p>

            @if (in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true))
                <p><strong>Your recovery codes.</strong> Print them or store them in a password manager. Each code works once, if you lose your phone.</p>
                <ul class="codes">
                    @foreach ($user->recoveryCodes() as $code)
                        <li><code>{{ $code }}</code></li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('two-factor.recovery-codes') }}">
                @csrf
                <button type="submit">Create new recovery codes</button>
            </form>
        @elseif ($user->two_factor_secret)
            <p>1. Open an authenticator app on your phone, for example Google Authenticator, Microsoft Authenticator or 2FAS, and scan this code.</p>
            <div class="qr">{!! $user->twoFactorQrCodeSvg() !!}</div>
            <p class="muted">Can't scan it? Enter this key in the app instead: <code>{{ decrypt($user->two_factor_secret) }}</code></p>

            <p>2. Enter the 6-digit code the app shows.</p>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="inline-form">
                @csrf
                <div @class(['field', 'invalid' => $errors->confirmTwoFactorAuthentication->has('code')])>
                    <label for="code">Code</label>
                    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required>
                    @if ($errors->confirmTwoFactorAuthentication->has('code'))
                        <small class="error">{{ $errors->confirmTwoFactorAuthentication->first('code') }}</small>
                    @endif
                </div>
                <button type="submit" class="primary">Confirm</button>
            </form>
        @else
            <p><span class="badge warn">Off</span> Every officer must use two-factor sign-in, because the register holds personal and bank data.
                You need an authenticator app on your phone, for example Google Authenticator, Microsoft Authenticator or 2FAS.</p>
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button type="submit" class="primary">Set up two-factor sign-in</button>
            </form>
        @endif
    </section>

    <section class="card">
        <h2>Change password</h2>
        <form method="POST" action="{{ route('user-password.update') }}" class="grid two">
            @csrf
            @method('PUT')
            @foreach ([
                'current_password' => ['Current password', 'current-password'],
                'password' => ['New password', 'new-password'],
                'password_confirmation' => ['Repeat new password', 'new-password'],
            ] as $name => [$label, $autocomplete])
                <div @class(['field', 'invalid' => $errors->updatePassword->has($name)])>
                    <label for="{{ $name }}">{{ $label }}</label>
                    <input id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" required>
                    @if ($name === 'password')
                        <small class="hint">At least 12 characters with upper and lower case letters and a number.</small>
                    @endif
                    @if ($errors->updatePassword->has($name))
                        <small class="error">{{ $errors->updatePassword->first($name) }}</small>
                    @endif
                </div>
            @endforeach
            <div class="actions full"><button type="submit" class="primary">Change password</button></div>
        </form>
    </section>
</x-layouts.app>
