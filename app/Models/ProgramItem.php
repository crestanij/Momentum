<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'exercise_id',
        'days_of_week',
        'sort_order',
        'target_sets',
        'target_reps',
        'target_duration_seconds',
        'target_weight_kg',
    ];

    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'sort_order' => 'integer',
            'target_sets' => 'integer',
            'target_reps' => 'integer',
            'target_duration_seconds' => 'integer',
            'target_weight_kg' => 'float',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function runsOnIsoDay(int $isoDay): bool
    {
        return in_array($isoDay, array_map('intval', $this->days_of_week ?? []), true);
    }
}
