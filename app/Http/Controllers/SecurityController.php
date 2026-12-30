<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Two-factor setup and password change for the signed-in officer (REQ-013).
 * The forms post to Fortify's routes.
 */
class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        return view('security.show', ['user' => $request->user()]);
    }
}
