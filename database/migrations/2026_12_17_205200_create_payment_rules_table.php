<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_type_id')->constrained('payment_types')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('frequency', 30)->default('monthly');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->unsignedTinyInteger('default_due_day')->nullable();
            $table->date('default_due_date')->nullable();
            $table->boolean('allow_installment')->default(false);
            $table->decimal('min_installment_amount', 15, 2)->nullable();
            $table->unsignedSmallInteger('max_installments')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['payment_type_id', 'academic_year_id', 'class_id', 'is_active'], 'payment_rules_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_rules');
    }
};
