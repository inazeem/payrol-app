<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_number')->unique();
            $table->string('title')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->text('address');
            $table->string('postcode');
            $table->date('date_of_birth');
            $table->string('national_insurance_number')->unique();
            $table->string('tax_code')->default('1257L');
            $table->decimal('annual_salary', 10, 2);
            $table->decimal('hourly_rate', 8, 2)->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract']);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_sort_code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('pension_opted_out')->default(false);
            $table->decimal('pension_contribution_percentage', 5, 2)->default(5.00);
            $table->json('emergency_contact')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
