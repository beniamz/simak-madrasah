<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 50)->unique();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->date('transaction_date')->index();
            $table->timestamp('posted_at')->index();
            $table->string('direction', 10)->index();
            $table->string('source_type', 40)->index();
            $table->string('source_model_type')->nullable();
            $table->unsignedBigInteger('source_model_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->text('description');
            $table->string('status', 30)->default('posted')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cash_account_id', 'transaction_date', 'status'], 'cash_tx_account_date_status_idx');
            $table->index(['source_model_type', 'source_model_id'], 'cash_tx_source_morph_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
