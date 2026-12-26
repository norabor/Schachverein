<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fees (REQ-008 to REQ-012). Amounts are stored in euro cents.
 *
 * The club has not yet confirmed its categories, family discount or pro rata
 * rule, so categories are rows per year and the remaining rules sit in a JSON
 * settings column that can grow without schema changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        // One row per fee year. billed_at freezes the year (REQ-011).
        Schema::create('fee_years', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->date('reference_date'); // date on which a member's category is decided
            $table->json('settings')->nullable(); // family discount, pro rata, ...
            $table->timestamp('billed_at')->nullable();
            $table->foreignId('billed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // REQ-008: rates per category and year, for example youth, adult, senior, student.
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_year_id')->constrained()->cascadeOnDelete();
            $table->string('key', 30);
            $table->string('name', 100);
            $table->unsignedTinyInteger('min_age')->nullable();
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->unsignedInteger('amount_cents');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['fee_year_id', 'key']);
        });

        // REQ-009 to REQ-011: one fee per member and year, with breakdown and override.
        Schema::create('member_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('calculated_cents');
            $table->json('breakdown'); // line-by-line explanation of the calculation
            $table->unsignedInteger('override_cents')->nullable();
            $table->text('override_reason')->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('overridden_at')->nullable();
            $table->timestamps();

            $table->unique(['member_id', 'fee_year_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_fees');
        Schema::dropIfExists('fee_categories');
        Schema::dropIfExists('fee_years');
    }
};
