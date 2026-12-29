<?php

namespace Database\Seeders;

use App\Models\FeeYear;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/** Safe on the live server: sets up the starting fee rules and the bank directory. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) date('Y');
        if (! FeeYear::where('year', $year)->exists()) {
            FeeYear::createWithDefaults($year);
        }
        Artisan::call('banks:import');
    }
}
