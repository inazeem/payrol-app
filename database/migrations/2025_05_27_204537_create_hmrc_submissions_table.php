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
        Schema::create('hmrc_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('submission_type'); // 'FPS', 'EPS', 'EYU'
            $table->string('tax_year'); // e.g., '2024-25'
            $table->string('pay_period'); // e.g., '2024-01'
            $table->json('employee_ids'); // Array of employee IDs included
            $table->json('submission_data'); // Full submission payload
            $table->string('correlation_id')->nullable(); // HMRC correlation ID
            $table->string('status')->default('pending'); // pending, submitted, accepted, rejected
            $table->text('hmrc_response')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hmrc_submissions');
    }
};
