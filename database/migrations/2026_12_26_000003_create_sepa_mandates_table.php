<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEPA direct debit mandates (REQ-007). A member can have several over time;
 * the one without revoked_on is the current one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sepa_mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 35)->unique(); // SEPA limit: 35 characters
            $table->date('signed_on');
            $table->date('revoked_on')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'revoked_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepa_mandates');
    }
};
