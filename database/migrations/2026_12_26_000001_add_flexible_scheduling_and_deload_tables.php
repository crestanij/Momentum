<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_items', function (Blueprint $table) {
            $table->string('schedule_mode', 20)->default('fixed')->after('days_of_week');
            $table->unsignedTinyInteger('weekly_target_sessions')->nullable()->after('schedule_mode');
        });

        Schema::create('deload_weeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start_date'); // ISO Monday (YYYY-MM-DD)
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'week_start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deload_weeks');

        Schema::table('program_items', function (Blueprint $table) {
            $table->dropColumn(['schedule_mode', 'weekly_target_sessions']);
        });
    }
};
