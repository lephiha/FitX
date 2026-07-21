<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CoachSchedule extends Model
{
    protected $table = 'coach_schedules';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'coach_profile_id',
        'schedule_date',
        'start_time',
        'end_time',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Get the coach profile that owns this schedule slot.
     */
    public function coachProfile(): BelongsTo
    {
        return $this->belongsTo(CoachProfile::class, 'coach_profile_id');
    }
}
