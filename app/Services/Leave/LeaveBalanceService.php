<?php

namespace App\Services\Leave;

use App\Models\hrm\LeaveType;
use App\Models\hrm\Leave\LeaveApplication;
use App\Models\hrm\Leave\LeaveBalance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveBalanceService
{
    /**
     * Get employee leave balances.
     */
    public function getEmployeeBalances(
        User $user,
        ?int $year = null
    ) {
        return $user->getDynamicLeaveBalances($year ?? now()->year);
    }

    /**
     * Get or create an employee leave balance.
     */
    public function getOrCreateBalance(
        User $user,
        LeaveType $leaveType,
        int $year
    ): LeaveBalance {
        return LeaveBalance::firstOrCreate(
            [
                'employee_id' => $user->id,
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
     * Reserve leave balance when application is submitted.
     */
    public function reserve(
        LeaveApplication $application
    ): void {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (!$application->leaveType?->is_paid) {
                return;
            }

            $balance = $this->getLockedBalance($application);

            $days = (float) $application->total_days;

            $available = (float) $balance->total_allocated
                - (float) $balance->used
                - (float) $balance->pending;

            if ($days > $available) {
                throw ValidationException::withMessages([
                    'leave_type_id' => "Insufficient leave balance. Available: {$available} days.",
                ]);
            }

            $balance->pending = (float) $balance->pending + $days;
            $balance->save();
        });
    }

    /**
     * Move pending balance to used after final approval.
     */
    public function approve(
        LeaveApplication $application
    ): void {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (!$application->leaveType?->is_paid) {
                return;
            }

            $balance = $this->getLockedBalance($application);

            $days = (float) $application->total_days;

            if ((float) $balance->pending < $days) {
                throw ValidationException::withMessages([
                    'leave_type_id' => 'Pending leave balance is insufficient for approval.',
                ]);
            }

            $balance->pending = (float) $balance->pending - $days;
            $balance->used = (float) $balance->used + $days;

            $balance->save();
        });
    }

    /**
     * Restore pending balance after rejection/cancellation.
     */
    public function release(
        LeaveApplication $application
    ): void {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (!$application->leaveType?->is_paid) {
                return;
            }

            $balance = $this->getLockedBalance($application);

            $days = (float) $application->total_days;

            if ((float) $balance->pending < $days) {
                throw ValidationException::withMessages([
                    'leave_type_id' => 'Cannot release leave balance: pending balance is insufficient.',
                ]);
            }

            $balance->pending = (float) $balance->pending - $days;

            $balance->save();
        });
    }

    /**
     * Move used balance back to pending after reverting approval.
     */
    public function revert(
        LeaveApplication $application
    ): void {
        DB::transaction(function () use ($application) {
            $application->loadMissing('leaveType');

            if (!$application->leaveType?->is_paid) {
                return;
            }

            $balance = $this->getLockedBalance($application);

            $days = (float) $application->total_days;

            if ((float) $balance->used < $days) {
                throw ValidationException::withMessages([
                    'leave_type_id' => 'Used leave balance is insufficient for reverting.',
                ]);
            }

            $balance->used = (float) $balance->used - $days;
            $balance->pending = (float) $balance->pending + $days;

            $balance->save();
        });
    }

    /**
     * Lock balance record for concurrent operations.
     */
    protected function getLockedBalance(
        LeaveApplication $application
    ): LeaveBalance {
        $leaveType = $application->leaveType;

        $balance = $this->getOrCreateBalance(
            $application->employee,
            $leaveType,
            $application->start_date->year
        );

        return LeaveBalance::query()
            ->whereKey($balance->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Check available leave balance.
     */
    public function hasSufficientBalance(
        User $user,
        LeaveType $leaveType,
        float $days,
        int $year
    ): bool {
        if (!$leaveType->is_paid) {
            return true;
        }

        $balance = $this->getOrCreateBalance(
            $user,
            $leaveType,
            $year
        );

        $available = (float) $balance->total_allocated
            - (float) $balance->used
            - (float) $balance->pending;

        return $days <= $available;
    }
}
