<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Branch extends Model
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
        'code',
        'name',
        'phone',
        'email',
        'address',
        'status',
    ];

    /**
     * Auto-generate UUID when creating a branch.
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
            'status' => \App\Enums\Status::class,
        ];
    }

    /**
     * Get the users belonging to the branch.
     * 
     * @return HasMany
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
