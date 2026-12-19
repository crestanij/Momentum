<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutLog extends Model
{
    use HasFactory;

    public const SIDE_BOTH = 'both';
    public const SIDE_LEFT = 'left';
    public const SIDE_RIGHT = 'right';

    protected $fillable = [
        'user_id',
        'exercise_id',
        'program_item_id',
        'logged_for_date',
        'logged_at',
        'side',
        'set_number',
        'reps',
        'duration_seconds',
        'weight_kg',
        'is_pb',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'logged_for_date' => 'date:Y-m-d',
            'logged_at' => 'datetime',
            'set_number' => 'integer',
            'reps' => 'integer',
            'duration_seconds' => 'integer',
            'weight_kg' => 'float',
            'is_pb' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function programItem(): BelongsTo
    {
        return $this->belongsTo(ProgramItem::class);
    }
}
