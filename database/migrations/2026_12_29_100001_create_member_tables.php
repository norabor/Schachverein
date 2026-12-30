<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('member_number', 50)->unique();
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('birth_name', 100)->nullable();
            $table->string('street', 200)->nullable();
            $table->string('zip', 20)->nullable();
            $table->string('city', 100)->nullable();
            $table->char('country', 2)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('place_of_birth', 100)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('mother_name', 200)->nullable();
            $table->string('father_name', 200)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('mobile', 40)->nullable();
            $table->string('email', 254)->nullable();
            $table->string('email_mother', 254)->nullable();
            $table->string('email_father', 254)->nullable();
            // IBAN is stored encrypted (REQ-006), so it is a text column.
            $table->text('iban')->nullable();
            $table->string('bic', 11)->nullable();
            $table->string('bank_name', 200)->nullable();
            $table->string('account_holder', 200)->nullable();
            $table->date('entry_date')->nullable();
            $table->date('leave_date')->nullable();
            $table->string('fide_id', 10)->nullable()->unique();
            $table->char('fide_nation', 3)->nullable();
            $table->longText('comments')->nullable();
            $table->string('membership_type', 20)->default('active');
            $table->string('reduced_reason', 20)->nullable();
            $table->date('reduced_valid_until')->nullable();
            $table->boolean('bonn_pass')->default(false);
            $table->date('bonn_pass_valid_until')->nullable();
            $table->foreignId('family_group_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('anonymised_at')->nullable();
            $table->timestamps();

            $table->index('last_name');
            $table->index('leave_date');
        });

        Schema::create('member_nationalities', function (Blueprint $table) {
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->char('country', 2);
            $table->primary(['member_id', 'country']);
        });

        // Numbers of deleted members, so a member number is never reused (REQ-016).
        Schema::create('retired_member_numbers', function (Blueprint $table) {
            $table->string('member_number', 50)->primary();
            $table->timestamp('retired_at');
        });

        Schema::create('sepa_mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 35)->unique();
            $table->date('signed_on');
            $table->date('revoked_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepa_mandates');
        Schema::dropIfExists('retired_member_numbers');
        Schema::dropIfExists('member_nationalities');
        Schema::dropIfExists('members');
        Schema::dropIfExists('family_groups');
    }
};
