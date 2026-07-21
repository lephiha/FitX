<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Membership extends Model
{
    use SoftDeletes;

    protected $table = 'member_packages';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'contract_number',
        'member_id',
        'package_id',
        'coach_id',
        'price_paid',
        'remaining_sessions',
        'start_date',
        'end_date',
        'status',
        'payment_status',
        'notes',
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
            'price_paid' => 'decimal:2',
            'remaining_sessions' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Get the member who purchased this membership.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the plan this membership is based on.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'package_id');
    }

    /**
     * Get the coach assigned to this membership.
     */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    /**
     * Get the freeze pauses recorded for this membership.
     */
    public function pauses(): HasMany
    {
        return $this->hasMany(PackagePause::class, 'member_package_id');
    }
}
