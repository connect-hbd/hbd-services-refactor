<?php

namespace App\Models\hrm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    use SoftDeletes;

    protected $table = 'hr_notices';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'publish_date',
        'expiry_date',
        'attachment',
        'is_active',
        'is_pinned',
        'created_by',
    ];

    protected $casts = [
        'publish_date' => 'date',
        'expiry_date' => 'date',
        'is_active' => 'boolean',
        'is_pinned' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            \App\Models\User::class,
            'created_by'
        );
    }

    /**
     * Scope: Active notices.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('publish_date')
                    ->orWhereDate('publish_date', '<=', today());
            })
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhereDate('expiry_date', '>=', today());
            });
    }

    /**
     * Scope: Published notices.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('publish_date')
                ->orWhereDate('publish_date', '<=', today());
        });
    }
}