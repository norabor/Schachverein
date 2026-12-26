<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Strong passwords for officer accounts (REQ-013). On the live server
        // passwords are also checked against known data breaches.
        Password::defaults(function () {
            $rule = Password::min(12)->letters()->mixedCase()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Permissions per role (REQ-013). Every signed-in officer may view,
        // add, edit and archive members.
        Gate::define('manage-bank-details', fn (User $user) => $user->role->canSeeBankDetails());
        Gate::define('administer', fn (User $user) => $user->role->canAdminister());

        Event::listen(Login::class, function (Login $event) {
            if (! $event->user instanceof User) {
                return;
            }

            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

            // The password was just entered, so setting up two-factor sign-in
            // right after signing in needs no second password prompt.
            if (request()?->hasSession()) {
                request()->session()->put('auth.password_confirmed_at', time());
            }

            DB::table('audit_logs')->insert([
                'user_id' => $event->user->id,
                'action' => 'auth.login',
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);
        });

        Paginator::defaultView('pagination');
    }
}
