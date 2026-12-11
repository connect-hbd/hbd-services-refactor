<?php

namespace App\Services\Leave;

use App\Models\hrm\Employee;
use App\Models\hrm\Leave\LeaveApplication;
use App\Models\hrm\Leave\LeaveBalance;
use App\Models\hrm\LeaveType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveBalanceService
{
    /**
     * Return a balance row for every active leave type for the given year.
     * Rows are created on demand so newly configured leave types appear.
     */
    public function getBalancesForEmployee(
        Employee $employee,
        ?int $year = null
    ): Collection {
        $year ??= (int) now()->year;

        return LeaveType::query()
            ->active()
            ->orderBy('name')
            ->get()
            ->map(function (LeaveType $leaveType) use ($employee, $year) {
                $balance = $this->getOrCreateBalance(
                    $employee,
                    $leaveType,
                    $year
                );

                $balance->setRelation('leaveType', $leaveType);

                return $balance;
            });
    }

    /**
     * Get or create an employee leave balance row.
     */
    public function getOrCreateBalance(
        Employee $employee,
        LeaveType $leaveType,
        int $year
    ): LeaveBalance {
        return LeaveBalance::firstOrCreate(
            [
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'year' => $year,
            ],
            [
                'total_allocated' => $leaveType->max_days_per_year,
                'used' => 0,
                'pending' => 0,
            ]
        );
    }

    /**
     * Reserve balance when an application is submitted.
     */
    public function reserve(LeaveApplication $application): void
    {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (! $this->requiresBalance($application)) {
                return;
            }

            $balance = $this->getLockedBalance($application);
            $days = (float) $application->total_days;

            if ($days > $balance->available) {
                throw ValidationException::withMessages([
                    'leave_type_id' => 'Insufficient leave balance. Available: '
                        . number_format($balance->available, 2)
                        . ' days.',
                ]);
            }

            $balance->pending = round((float) $balance->pending + $days, 2);
            $balance->save();
        });
    }

    /**
     * Move reserved days to used after final approval.
     */
    public function approve(LeaveApplication $application): void
    {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (! $this->requiresBalance($application)) {
                return;
            }

            $balance = $this->getLockedBalance($application);
            $days = (float) $application->total_days;

            $balance->pending = max(0, round((float) $balance->pending - $days, 2));
            $balance->used = round((float) $balance->used + $days, 2);
            $balance->save();
        });
    }

    /**
     * Release reserved days after rejection or cancellation.
     */
    public function release(LeaveApplication $application): void
    {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (! $this->requiresBalance($application)) {
                return;
            }

            $balance = $this->getLockedBalance($application);
            $days = (float) $application->total_days;

            $balance->pending = max(0, round((float) $balance->pending - $days, 2));
            $balance->save();
        });
    }

    /**
     * Move used days back to pending when an approved leave is reverted.
     */
    public function revert(LeaveApplication $application): void
    {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (! $this->requiresBalance($application)) {
                return;
            }

            $balance = $this->getLockedBalance($application);
            $days = (float) $application->total_days;

            $balance->used = max(0, round((float) $balance->used - $days, 2));
            $balance->pending = round((float) $balance->pending + $days, 2);
            $balance->save();
        });
    }

    /**
     * Check whether an employee has enough remaining balance.
     */
    public function hasSufficientBalance(
        Employee $employee,
        LeaveType $leaveType,
        float $days,
        int $year
    ): bool {
        if (! $leaveType->is_paid) {
            return true;
        }

        $balance = $this->getOrCreateBalance($employee, $leaveType, $year);

        return $days <= $balance->available;
    }

    /**
     * Only paid leave types consume balance.
     */
    protected function requiresBalance(LeaveApplication $application): bool
    {
        return (bool) $application->leaveType?->is_paid;
    }

    /**
     * Lock the balance row for concurrent balance updates.
     */
    protected function getLockedBalance(
        LeaveApplication $application
    ): LeaveBalance {
        $application->loadMissing(['leaveType', 'employee']);

        $balance = $this->getOrCreateBalance(
            $application->employee,
            $application->leaveType,
            $application->start_date->year
        );

        return LeaveBalance::query()
            ->whereKey($balance->id)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
