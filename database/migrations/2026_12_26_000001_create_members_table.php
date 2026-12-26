<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member register (REQ-016, attributes 1-14 and 17-25).
 *
 * Only member_number is required. Bank details live in member_bank_accounts
 * so that they are never loaded together with the general member data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();

            // 19: required, unique across current and former members, never reused.
            // Rows are anonymised rather than deleted (REQ-014), so the number stays taken.
            $table->string('member_number', 50)->unique();

            // 1, 2, 20: names
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('birth_name', 100)->nullable();

            // 3-6: address
            $table->string('street')->nullable();
            $table->string('zip_code', 20)->nullable();
            $table->string('city')->nullable();
            $table->char('country', 2)->nullable()->default('DE'); // ISO 3166-1 alpha-2

            // 7, 21, 23: birth and gender
            $table->date('birth_date')->nullable();
            $table->string('place_of_birth')->nullable();
            $table->string('gender', 10)->nullable(); // female, male, diverse

            // 8, 9: parents (relevant for members under 18)
            $table->string('mother_name')->nullable();
            $table->string('father_name')->nullable();

            // 10-14: contact
            $table->string('phone', 40)->nullable();
            $table->string('mobile_phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('mother_email')->nullable();
            $table->string('father_email')->nullable();

            // 24, 25: FIDE
            $table->unsignedBigInteger('fide_id')->nullable()->unique(); // up to 10 digits
            $table->char('fide_nation', 3)->nullable(); // e.g. GER

            // 17, 18: membership period. A date of leave means archived (REQ-002).
            $table->date('entry_date')->nullable();
            $table->date('leave_date')->nullable()->index();

            // REQ-014: set when personal details were removed after the retention period.
            $table->timestamp('anonymised_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // REQ-003: search by name, sort by last name, birth date or entry date.
            $table->index(['last_name', 'first_name']);
            $table->index('first_name');
            $table->index('birth_date');
            $table->index('entry_date');
        });

        // 22 / REQ-004: one or more nationalities per member.
        Schema::create('member_nationalities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->char('country_code', 2); // ISO 3166-1 alpha-2
            $table->timestamps();

            $table->unique(['member_id', 'country_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_nationalities');
        Schema::dropIfExists('members');
    }
};
