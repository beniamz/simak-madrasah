<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_rule_id')->constrained('payment_rules')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('period_label', 100);
            $table->unsignedTinyInteger('period_month')->nullable();
            $table->unsignedSmallInteger('period_year')->nullable();
            $table->date('billing_date');
            $table->date('due_date')->index();
            $table->boolean('is_generated')->default(false)->index();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['payment_rule_id', 'period_label'], 'payment_schedules_rule_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_schedules');
    }
};
