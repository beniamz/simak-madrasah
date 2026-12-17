<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 50)->unique();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->timestamp('paid_at')->index();
            $table->decimal('total_amount', 15, 2);
            $table->decimal('refunded_amount', 15, 2)->default(0);
            $table->string('reference_number', 100)->nullable();
            $table->string('payer_name', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('posted')->index();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->unsignedInteger('receipt_printed_count')->default(0);
            $table->timestamps();

            $table->index(['student_id', 'status', 'payment_date'], 'payments_student_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
