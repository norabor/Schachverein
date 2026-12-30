<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bank directory used to suggest the BIC and bank name from an IBAN
 * (REQ-005). Filled from the Bundesbank's bank code file with
 * `php artisan banks:import`. This is public data, not member data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->char('country', 2);
            $table->string('bank_code', 15);
            $table->string('bic', 11)->nullable();
            $table->string('name');
            $table->timestamps();

            $table->unique(['country', 'bank_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banks');
    }
};
