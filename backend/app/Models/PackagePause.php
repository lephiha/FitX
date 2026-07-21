<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PackagePause extends Model
{
    use SoftDeletes;

    protected $table = 'package_pauses';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'member_package_id',
        'paused_from',
        'paused_to',
        'status',
        'reason',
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
            'paused_from' => 'date',
            'paused_to' => 'date',
        ];
    }

    /**
     * Get the membership this freeze pause belongs to.
     */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'member_package_id');
    }
}
