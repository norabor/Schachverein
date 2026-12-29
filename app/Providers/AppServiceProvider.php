<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {

        foreach (array_keys(Permissions::map()) as $ability) {
            Gate::define($ability, fn (User $user) => $user->active && Permissions::allows($user->role, $ability));
        }
    }
}
