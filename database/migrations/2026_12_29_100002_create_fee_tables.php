<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_years', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->string('status', 10)->default('draft');
            $table->unsignedTinyInteger('child_max_age')->default(12);
            $table->unsignedTinyInteger('youth_max_age')->default(17);
            $table->unsignedTinyInteger('bonn_pass_months')->default(3);
            $table->unsignedTinyInteger('family_two_months')->default(1);
            $table->unsignedTinyInteger('family_three_months')->default(2);
            $table->timestamp('calculated_at')->nullable();
            $table->timestamp('billed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_year_id')->constrained()->cascadeOnDelete();
            $table->string('key', 20);
            $table->string('name', 100);
            $table->unsignedInteger('yearly_cents');
            $table->timestamps();
            $table->unique(['fee_year_id', 'key']);
        });

        Schema::create('member_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_year_id')->constrained()->restrictOnDelete();
            $table->string('category_key', 20)->nullable();
            $table->integer('calculated_cents')->nullable();
            $table->integer('amount_cents');
            $table->integer('paid_cents')->default(0);
            $table->string('status', 12)->default('open');
            $table->json('breakdown')->nullable();
            $table->json('hints')->nullable();
            $table->boolean('is_manual')->default(false);
            $table->text('manual_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['member_id', 'fee_year_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_fee_id')->constrained()->cascadeOnDelete();
            $table->date('paid_on');
            $table->integer('amount_cents');
            $table->string('method', 12);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->string('subject_type', 30)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at');
            $table->index(['subject_type', 'subject_id']);
            $table->index('action');
        });

        // Bank directory used to suggest BIC and bank name from an IBAN (REQ-005).
        Schema::create('banks', function (Blueprint $table) {
            $table->char('country', 2);
            $table->string('bank_code', 12);
            $table->string('bic', 11)->nullable();
            $table->string('name', 200);
            $table->primary(['country', 'bank_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banks');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('member_fees');
        Schema::dropIfExists('fee_categories');
        Schema::dropIfExists('fee_years');
    }
};
