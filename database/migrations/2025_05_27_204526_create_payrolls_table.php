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
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->string('pay_period'); // e.g., '2024-01', 'weekly-2024-W01'
            $table->date('pay_date');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('gross_pay', 10, 2);
            $table->decimal('basic_pay', 10, 2);
            $table->decimal('overtime_pay', 10, 2)->default(0);
            $table->decimal('bonus', 10, 2)->default(0);
            $table->decimal('allowances', 10, 2)->default(0);
            $table->decimal('income_tax', 10, 2)->default(0);
            $table->decimal('employee_ni', 10, 2)->default(0);
            $table->decimal('employer_ni', 10, 2)->default(0);
            $table->decimal('employee_pension', 10, 2)->default(0);
            $table->decimal('employer_pension', 10, 2)->default(0);
            $table->decimal('student_loan', 10, 2)->default(0);
            $table->decimal('other_deductions', 10, 2)->default(0);
            $table->decimal('net_pay', 10, 2);
            $table->string('tax_code_used');
            $table->decimal('tax_free_allowance', 10, 2);
            $table->decimal('taxable_pay_to_date', 10, 2);
            $table->decimal('tax_paid_to_date', 10, 2);
            $table->decimal('ni_paid_to_date', 10, 2);
            $table->boolean('is_processed')->default(false);
            $table->boolean('is_submitted_to_hmrc')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->json('calculation_details')->nullable();
            $table->timestamps();
            
            $table->unique(['employee_id', 'pay_period']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
