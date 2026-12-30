<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member numbers that a member used before their number was changed
 * (REQ-016, attribute 19: never reused). New members cannot take them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retired_member_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('member_number', 50)->unique();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retired_member_numbers');
    }
};
