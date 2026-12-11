<?php

namespace App\Services\Leave;

use App\Models\hrm\Employee;
use App\Models\hrm\Leave\LeaveApplication;
use App\Models\hrm\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class LeaveApplicationService
{
    public function __construct(
        protected LeaveCalculationService $calculationService,
        protected LeaveBalanceService $balanceService,
        protected LeaveApprovalService $approvalService,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Listing
    |--------------------------------------------------------------------------
    */

    /**
     * Paginated admin/HR list with filters.
     */
    public function getAdminApplications(array $filters = []): LengthAwarePaginator
    {
        return $this->getApplications($filters, null, 15);
    }

    /**
     * Paginated list for a single employee's own history.
     */
    public function getEmployeeApplications(
        Employee $employee,
        array $filters = []
    ): LengthAwarePaginator {
        return $this->getApplications($filters, $employee->id, 10);
    }

    protected function getApplications(
        array $filters = [],
        ?int $employeeId = null,
        int $defaultPerPage = 15
    ): LengthAwarePaginator {
        $perPage = (int) ($filters['per_page'] ?? $defaultPerPage);

        return LeaveApplication::query()
            ->with([
                'employee.currentEmployment.designation',
                'leaveType',
                'reviewer',
            ])
            ->when(
                $employeeId !== null,
                fn (Builder $query) => $query->where('employee_id', $employeeId)
            )
            ->when(
                $employeeId === null && ! empty($filters['employee_id']),
                fn (Builder $query) => $query->where('employee_id', $filters['employee_id'])
            )
            ->when(
                ! empty($filters['status']),
                fn (Builder $query) => $query->where('status', $filters['status'])
            )
            ->when(
                ! empty($filters['leave_type_id']),
                fn (Builder $query) => $query->where('leave_type_id', $filters['leave_type_id'])
            )
            ->when(
                ! empty($filters['search']),
                function (Builder $query) use ($filters) {
                    $search = trim((string) $filters['search']);

                    $query->where(function (Builder $query) use ($search) {
                        $query->where('reason', 'like', "%{$search}%")
                            ->orWhereHas('leaveType', function (Builder $leaveType) use ($search) {
                                $leaveType->where('name', 'like', "%{$search}%");
                            })
                            ->orWhereHas('employee', function (Builder $employee) use ($search) {
                                $employee->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhereHas('user', function (Builder $user) use ($search) {
                                        $user->where('name', 'like', "%{$search}%")
                                            ->orWhere('email', 'like', "%{$search}%");
                                    });
                            });
                    });
                }
            )
            ->when(
                ! empty($filters['start_date']) && ! empty($filters['end_date']),
                fn (Builder $query) => $query->whereDate(
                    'start_date',
                    '<=',
                    $filters['end_date']
                )->whereDate('end_date', '>=', $filters['start_date'])
            )
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('applied_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Number of pending applications for an employee.
     */
    public function countPendingFor(Employee $employee): int
    {
        return LeaveApplication::query()
            ->forEmployee($employee->id)
            ->pending()
            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function submit(
        Employee $employee,
        array $data,
        ?UploadedFile $attachment = null
    ): LeaveApplication {
        $leaveType = LeaveType::query()
            ->active()
            ->findOrFail($data['leave_type_id']);

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $isHalfDay = (bool) ($data['is_half_day'] ?? false);
        $halfDayType = $isHalfDay ? ($data['half_day_type'] ?? null) : null;

        $this->validateApplication(
            $employee,
            $start,
            $end,
            $leaveType,
            $isHalfDay,
            $halfDayType,
            $attachment !== null
        );

        $totalDays = $this->calculationService->calculate(
            $employee,
            $start,
            $end,
            $isHalfDay
        );

        if ($totalDays <= 0) {
            throw ValidationException::withMessages([
                'start_date' => 'No eligible leave days found in the selected period.',
            ]);
        }

        $this->calculationService->validateMaximumDays($totalDays);

        $this->validateBalance(
            $employee,
            $leaveType,
            $totalDays,
            $start->year
        );

        $attachmentPath = $attachment
            ? $attachment->store('leave-attachments', $this->disk())
            : null;

        try {
            return DB::transaction(function () use (
                $employee,
                $leaveType,
                $start,
                $end,
                $totalDays,
                $isHalfDay,
                $halfDayType,
                $data,
                $attachmentPath
            ) {
                $application = LeaveApplication::create([
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    'total_days' => $totalDays,
                    'is_half_day' => $isHalfDay,
                    'half_day_type' => $halfDayType,
                    'reason' => $data['reason'],
                    'attachment' => $attachmentPath,
                    'status' => LeaveApplication::STATUS_PENDING,
                    'applied_at' => now(),
                ]);

                $this->balanceService->reserve($application);

                return $application;
            });
        } catch (Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk($this->disk())->delete($attachmentPath);
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */

    public function update(
        LeaveApplication $application,
        array $data,
        ?UploadedFile $attachment = null
    ): LeaveApplication {
        if (! $application->isPending()) {
            throw ValidationException::withMessages([
                'status' => 'Only pending leave applications can be edited.',
            ]);
        }

        $leaveType = LeaveType::query()
            ->active()
            ->findOrFail($data['leave_type_id']);

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $isHalfDay = (bool) ($data['is_half_day'] ?? false);
        $halfDayType = $isHalfDay ? ($data['half_day_type'] ?? null) : null;

        $this->validateApplication(
            $application->employee,
            $start,
            $end,
            $leaveType,
            $isHalfDay,
            $halfDayType,
            $attachment !== null || $application->attachment !== null,
            $application->id
        );

        $totalDays = $this->calculationService->calculate(
            $application->employee,
            $start,
            $end,
            $isHalfDay
        );

        if ($totalDays <= 0) {
            throw ValidationException::withMessages([
                'start_date' => 'No eligible leave days found in the selected period.',
            ]);
        }

        $this->calculationService->validateMaximumDays($totalDays);

        $newAttachmentPath = $attachment
            ? $attachment->store('leave-attachments', $this->disk())
            : null;

        $oldAttachmentPath = $application->attachment;

        try {
            DB::transaction(function () use (
                $application,
                $leaveType,
                $start,
                $end,
                $totalDays,
                $isHalfDay,
                $halfDayType,
                $data,
                $newAttachmentPath
            ) {
                $application = LeaveApplication::query()
                    ->lockForUpdate()
                    ->findOrFail($application->id);

                if (! $application->isPending()) {
                    throw ValidationException::withMessages([
                        'status' => 'Only pending leave applications can be edited.',
                    ]);
                }

                // Release the previously reserved days first, then validate
                // and reserve again against the updated period.
                $this->balanceService->release($application);

                $this->validateBalance(
                    $application->employee,
                    $leaveType,
                    $totalDays,
                    $start->year
                );

                $attributes = [
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    'total_days' => $totalDays,
                    'is_half_day' => $isHalfDay,
                    'half_day_type' => $halfDayType,
                    'reason' => $data['reason'],
                ];

                if ($newAttachmentPath) {
                    $attributes['attachment'] = $newAttachmentPath;
                }

                $application->update($attributes);

                $application->load('leaveType');

                $this->balanceService->reserve($application);
            });

            if ($newAttachmentPath && $oldAttachmentPath) {
                Storage::disk($this->disk())->delete($oldAttachmentPath);
            }

            return $application->refresh();
        } catch (Throwable $exception) {
            if ($newAttachmentPath) {
                Storage::disk($this->disk())->delete($newAttachmentPath);
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel / Delete
    |--------------------------------------------------------------------------
    */

    /**
     * Cancel an employee's own pending application.
     */
    public function cancel(
        LeaveApplication $application,
        Employee $employee
    ): void {
        DB::transaction(function () use ($application, $employee) {
            $application = LeaveApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($application->employee_id !== $employee->id) {
                abort(403, 'You cannot cancel another employee\'s leave.');
            }

            if (! $application->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending leave applications can be cancelled.',
                ]);
            }

            $application->update([
                'status' => LeaveApplication::STATUS_CANCELLED,
            ]);

            $this->balanceService->release($application);
        });
    }

    /**
     * Delete a pending application and release its reserved balance.
     */
    public function destroyApplication(LeaveApplication $application): void
    {
        DB::transaction(function () use ($application) {
            $application = LeaveApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (! $application->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending leave applications can be deleted.',
                ]);
            }

            $this->balanceService->release($application);

            $attachment = $application->attachment;

            $application->delete();

            if ($attachment) {
                Storage::disk($this->disk())->delete($attachment);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Approval
    |--------------------------------------------------------------------------
    */

    public function approve(
        LeaveApplication $application,
        User $reviewer,
        ?string $comments = null
    ): void {
        DB::transaction(function () use ($application, $reviewer, $comments) {
            $application = LeaveApplication::query()
                ->with('leaveType')
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (! $application->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending applications can be approved.',
                ]);
            }

            $application->update([
                'status' => LeaveApplication::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_comments' => $comments,
            ]);

            $this->balanceService->approve($application);
        });
    }

    public function reject(
        LeaveApplication $application,
        User $reviewer,
        string $comments
    ): void {
        DB::transaction(function () use ($application, $reviewer, $comments) {
            $application = LeaveApplication::query()
                ->with('leaveType')
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (! $application->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending applications can be rejected.',
                ]);
            }

            $application->update([
                'status' => LeaveApplication::STATUS_REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_comments' => $comments,
            ]);

            $this->balanceService->release($application);
        });
    }

    /**
     * Revert an approved future leave back to pending.
     */
    public function revert(LeaveApplication $application): void
    {
        DB::transaction(function () use ($application) {
            $application = LeaveApplication::query()
                ->with('leaveType')
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (! $this->canRevert($application)) {
                throw ValidationException::withMessages([
                    'status' => 'This leave application cannot be reverted.',
                ]);
            }

            $application->update([
                'status' => LeaveApplication::STATUS_PENDING,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_comments' => null,
            ]);

            $this->balanceService->revert($application);
        });
    }

    public function canRevert(LeaveApplication $application): bool
    {
        return $application->isApproved()
            && $application->start_date->isAfter(today());
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    protected function validateApplication(
        Employee $employee,
        Carbon $start,
        Carbon $end,
        LeaveType $leaveType,
        bool $isHalfDay,
        ?string $halfDayType,
        bool $hasAttachment,
        ?int $exceptId = null
    ): void {
        if ($start->gt($end)) {
            throw ValidationException::withMessages([
                'end_date' => 'End date must be after or equal to start date.',
            ]);
        }

        if ($start->lt(today())) {
            throw ValidationException::withMessages([
                'start_date' => 'You cannot apply for leave in the past.',
            ]);
        }

        if ($isHalfDay && ! $start->isSameDay($end)) {
            throw ValidationException::withMessages([
                'end_date' => 'Half-day leave must be for a single day.',
            ]);
        }

        if ($isHalfDay && ! in_array($halfDayType, ['first_half', 'second_half'], true)) {
            throw ValidationException::withMessages([
                'half_day_type' => 'Please select first half or second half.',
            ]);
        }

        if ($this->hasOverlappingLeave($employee, $start, $end, $exceptId)) {
            throw ValidationException::withMessages([
                'start_date' => 'This employee already has a pending or approved leave in this date range.',
            ]);
        }

        if ($this->calculationService->isPureWeekendLeave($employee, $start, $end)) {
            throw ValidationException::withMessages([
                'start_date' => 'You cannot apply for leave only on weekend days.',
            ]);
        }

        if ($this->calculationService->hasPublicHoliday($start, $end)) {
            throw ValidationException::withMessages([
                'start_date' => $this->calculationService
                    ->getHolidayErrorMessage($start, $end),
            ]);
        }

        if ($leaveType->requires_document && ! $hasAttachment) {
            throw ValidationException::withMessages([
                'attachment' => "A supporting document is required for {$leaveType->name}.",
            ]);
        }
    }

    protected function validateBalance(
        Employee $employee,
        LeaveType $leaveType,
        float $days,
        int $year
    ): void {
        if (! $this->balanceService->hasSufficientBalance(
            $employee,
            $leaveType,
            $days,
            $year
        )) {
            throw ValidationException::withMessages([
                'leave_type_id' => "Insufficient balance for {$leaveType->name}.",
            ]);
        }
    }

    /**
     * Check for overlapping pending/approved applications.
     */
    public function hasOverlappingLeave(
        Employee $employee,
        Carbon $start,
        Carbon $end,
        ?int $exceptId = null
    ): bool {
        return LeaveApplication::query()
            ->forEmployee($employee->id)
            ->whereIn('status', [
                LeaveApplication::STATUS_PENDING,
                LeaveApplication::STATUS_APPROVED,
            ])
            ->when(
                $exceptId,
                fn (Builder $query) => $query->where('id', '!=', $exceptId)
            )
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();
    }

    protected function disk(): string
    {
        return (string) config('leave.attachment_disk', 'public');
    }
}
