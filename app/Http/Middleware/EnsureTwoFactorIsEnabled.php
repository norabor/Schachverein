<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Two-factor sign-in is required for every officer (REQ-013). Until it is
 * set up, the officer can only reach the security page.
 */
class EnsureTwoFactorIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && config('fortify.require_two_factor') && ! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('security.show')
                ->with('warning', __('Please set up two-factor sign-in before you continue.'));
        }

        return $next($request);
    }
}
