<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercise extends Model
{
    use HasFactory;

    public const TYPE_REPS = 'reps';
    public const TYPE_TIMED_HOLD = 'timed_hold';
    public const TYPE_STRETCH = 'stretch';

    public const LATERALITY_BILATERAL = 'bilateral';
    public const LATERALITY_UNILATERAL = 'unilateral';

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'laterality',
        'default_weight_kg',
        'target_duration_seconds',
        'notes',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'default_weight_kg' => 'float',
            'target_duration_seconds' => 'integer',
            'is_archived' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programItems(): HasMany
    {
        return $this->hasMany(ProgramItem::class);
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function isTimed(): bool
    {
        return in_array($this->type, [self::TYPE_TIMED_HOLD, self::TYPE_STRETCH], true);
    }

    public function isUnilateral(): bool
    {
        return $this->laterality === self::LATERALITY_UNILATERAL;
    }
}
