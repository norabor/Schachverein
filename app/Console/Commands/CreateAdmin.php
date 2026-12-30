<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Http\Controllers\Api\V1\AuthController;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** Creates the first administrator account on a new installation. */
class CreateAdmin extends Command
{
    protected $signature = 'club:create-admin {email} {name}';

    protected $description = 'Create an administrator account';

    public function handle(): int
    {
        $password = $this->secret('Password (at least 12 characters, upper and lower case, digit, symbol)');
        $validator = Validator::make(
            ['email' => strtolower($this->argument('email')), 'password' => $password],
            ['email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', AuthController::passwordRule()]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        User::create(['email' => strtolower($this->argument('email')), 'name' => $this->argument('name'),
            'password' => $password, 'role' => Role::Admin, 'active' => true]);
        $this->info('Administrator created. Two-factor sign-in is set up at the first sign-in.');

        return self::SUCCESS;
    }
}
