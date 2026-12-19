<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type'); // reps | timed_hold | stretch
            $table->string('laterality')->default('bilateral'); // bilateral | unilateral
            $table->decimal('default_weight_kg', 6, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_archived', 'name']);
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });

        Schema::create('program_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->json('days_of_week'); // [1..7] ISO weekdays (1=Mon .. 7=Sun)
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('target_sets')->default(3);
            $table->unsignedInteger('target_reps')->nullable();
            $table->unsignedInteger('target_duration_seconds')->nullable();
            $table->decimal('target_weight_kg', 6, 2)->default(0);
            $table->timestamps();

            $table->index(['program_id', 'sort_order']);
        });

        Schema::create('workout_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_item_id')->nullable()->constrained('program_items')->nullOnDelete();
            $table->date('logged_for_date');
            $table->timestamp('logged_at');
            $table->string('side')->default('both'); // both | left | right
            $table->unsignedInteger('set_number')->default(1);
            $table->unsignedInteger('reps')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->decimal('weight_kg', 6, 2)->default(0);
            $table->boolean('is_pb')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'logged_for_date']);
            $table->index(['user_id', 'exercise_id', 'side', 'logged_for_date'], 'workout_logs_stats_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_logs');
        Schema::dropIfExists('program_items');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('exercises');
    }
};
