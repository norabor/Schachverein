<?php

use Laravel\Fortify\Features;

/*
 * Sign-in for officers (REQ-013). There is no self-registration: the
 * administrator creates every account. Two-factor sign-in is required for
 * everyone, see App\Http\Middleware\EnsureTwoFactorIsEnabled.
 */
return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => true,
    'home' => '/members',
    'prefix' => '',
    'domain' => null,
    'middleware' => ['web'],
    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],
    'views' => true,

    // Local development only: set REQUIRE_TWO_FACTOR=false in .env to skip the
    // two-factor setup. The setting is ignored when APP_ENV=production.
    'require_two_factor' => env('APP_ENV') === 'production' || (bool) env('REQUIRE_TWO_FACTOR', true),

    'features' => [
        Features::resetPasswords(),
        Features::updatePasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],
];
