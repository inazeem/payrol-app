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
        Schema::create('tax_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g., '1257L', 'BR', 'D0'
            $table->string('description');
            $table->decimal('personal_allowance', 10, 2);
            $table->decimal('basic_rate_threshold', 10, 2);
            $table->decimal('higher_rate_threshold', 10, 2);
            $table->decimal('additional_rate_threshold', 10, 2);
            $table->decimal('basic_rate', 5, 2); // 20%
            $table->decimal('higher_rate', 5, 2); // 40%
            $table->decimal('additional_rate', 5, 2); // 45%
            $table->string('tax_year'); // e.g., '2024-25'
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_codes');
    }
};
