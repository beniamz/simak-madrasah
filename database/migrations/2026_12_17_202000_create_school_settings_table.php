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
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('school_name');
            $table->string('foundation_name')->nullable();
            $table->string('npsn', 30)->nullable();
            $table->string('nsm', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('principal_name')->nullable();
            $table->string('principal_nip', 50)->nullable();
            $table->string('treasurer_name')->nullable();
            $table->string('treasurer_nip', 50)->nullable();
            $table->unsignedBigInteger('active_academic_year_id')->nullable()->index();
            $table->json('bank_account_info')->nullable();
            $table->text('receipt_footer_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
