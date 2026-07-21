<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MembershipPlan extends Model
{
    use SoftDeletes;

    protected $table = 'membership_packages';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'branch_id',
        'name',
        'description',
        'duration_months',
        'sessions_count',
        'price',
        'status',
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
            'status' => \App\Enums\Status::class,
            'duration_months' => 'integer',
            'sessions_count' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Get the branch this membership plan belongs to.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the memberships created under this plan.
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'package_id');
    }
}
