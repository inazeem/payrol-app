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
        Schema::create('deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->string('name'); // e.g., 'Union Dues', 'Parking', 'Loan Repayment'
            $table->string('type'); // 'fixed', 'percentage', 'variable'
            $table->decimal('amount', 10, 2)->nullable(); // for fixed amounts
            $table->decimal('percentage', 5, 2)->nullable(); // for percentage-based
            $table->boolean('is_pre_tax')->default(false); // before or after tax
            $table->boolean('is_recurring')->default(true);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deductions');
    }
};
