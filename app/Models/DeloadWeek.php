<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeloadWeek extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'week_start_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'week_start_date' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function isoWeekStartFor(CarbonImmutable $date): string
    {
        return $date->startOfWeek(CarbonImmutable::MONDAY)->format('Y-m-d');
    }
}
