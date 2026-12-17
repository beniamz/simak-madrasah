<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('system_opening_balance', 15, 2);
            $table->decimal('system_closing_balance', 15, 2);
            $table->decimal('actual_closing_balance', 15, 2)->nullable();
            $table->decimal('variance_amount', 15, 2)->default(0);
            $table->string('status', 30)->default('open')->index();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['cash_account_id', 'period_start', 'period_end'], 'fin_periods_account_dates_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_periods');
    }
};
