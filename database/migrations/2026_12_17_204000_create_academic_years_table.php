<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::table('school_settings', function (Blueprint $table) {
            $table->foreign('active_academic_year_id')
                ->references('id')
                ->on('academic_years')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropForeign(['active_academic_year_id']);
        });

        Schema::dropIfExists('academic_years');
    }
};
