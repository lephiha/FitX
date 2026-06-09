<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Member extends Model
{
    use SoftDeletes;

    /**
     * Disable auto-incrementing since we use UUIDs.
     * 
     * @var bool
     */
    public $incrementing = false;

    /**
     * The primary key type.
     * 
     * @var string
     */
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'member_code',
        'full_name',
        'phone',
        'email',
        'gender',
        'date_of_birth',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'avatar_url',
        'status',
        'branch_id',
        'assigned_coach_id',
        'notes',
    ];

    /**
     * Auto-generate UUID when creating a member.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'status' => \App\Enums\Status::class,
        ];
    }

    /**
     * Get the branch the member belongs to.
     * 
     * @return BelongsTo
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the coach assigned to the member.
     * 
     * @return BelongsTo
     */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_coach_id');
    }
}
