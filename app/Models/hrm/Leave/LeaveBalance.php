<?php

namespace App\Models\hrm\Leave;

use App\Models\hrm\Employee;
use App\Models\hrm\LeaveType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'year',
        'total_allocated',
        'used',
        'pending',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'total_allocated' => 'decimal:2',
            'used' => 'decimal:2',
            'pending' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where('year', $year);
    }

    /**
     * Remaining days that can still be applied for.
     */
    public function getAvailableAttribute(): float
    {
        $available = (float) $this->total_allocated
            - (float) $this->used
            - (float) $this->pending;

        return max(0, round($available, 2));
    }

    /**
     * Percentage of the allocation already used or reserved.
     */
    public function getConsumedPercentageAttribute(): int
    {
        $allocated = (float) $this->total_allocated;

        if ($allocated <= 0) {
            return 0;
        }

        $consumed = (float) $this->used + (float) $this->pending;

        return (int) min(100, round(($consumed / $allocated) * 100));
    }
}
