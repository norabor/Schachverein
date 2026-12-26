<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bank details (REQ-005, REQ-006, REQ-016 attributes 15, 16, 26, 27).
 *
 * Every value is encrypted by the model with the application key, so the
 * columns are TEXT. Encrypted values cannot be searched or sorted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('iban')->nullable();
            $table->text('bic')->nullable();
            $table->text('bank_name')->nullable();
            $table->text('account_holder')->nullable();
            // REQ-007: direct_debit needs a valid mandate, otherwise bank_transfer.
            $table->string('payment_method', 20)->default('bank_transfer');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_bank_accounts');
    }
};
