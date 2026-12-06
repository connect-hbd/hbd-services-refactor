<?php

namespace App\Services\Leave;

use App\Models\Attendance;
use App\Models\hrm\Leave\LeaveApplication;
use App\Models\hrm\LeaveType;
use App\Models\User;
use App\Services\Leave\LeaveApprovalService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LeaveApplicationService
{
    public function __construct(
        protected LeaveCalculationService $calculationService,
        protected LeaveBalanceService $balanceService,
        protected LeaveApprovalService $approvalService,
    ) {}

    /**
     * Get admin leave applications.
     */
    public function getAdminApplications(array $filters = [])
    {
        return LeaveApplication::query()
            ->with([
                'employee',
                'leaveType',
                'reviewer',
            ])
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where(
                    'status',
                    $filters['status']
                ),
                fn ($query) => $query->whereIn(
                    'status',
                    ['pending', 'approved']
                )
            )
            ->when(
                !empty($filters['employee_id']),
                fn ($query) => $query->where(
                    'employee_id',
                    $filters['employee_id']
                )
            )
            ->when(
                !empty($filters['leave_type_id']),
                fn ($query) => $query->where(
                    'leave_type_id',
                    $filters['leave_type_id']
                )
            )
            ->when(
                !empty($filters['start_date']) &&
                !empty($filters['end_date']),
                fn ($query) => $query->where(
                    'start_date',
                    '<=',
                    $filters['end_date']
                )->where(
                    'end_date',
                    '>=',
                    $filters['start_date']
                )
            )
            ->orderByRaw(
                "CASE WHEN status = 'pending' THEN 0 ELSE 1 END"
            )
            ->latest('created_at');
    }

    /**
     * Submit a new leave application.
     */
    public function submit(
        User $user,
        array $data,
        ?UploadedFile $attachment = null
    ): LeaveApplication {
        return DB::transaction(function () use (
            $user,
            $data,
            $attachment
        ) {
            $leaveType = LeaveType::query()
                ->active()
                ->findOrFail($data['leave_type_id']);

            $start = Carbon::parse($data['start_date'])->startOfDay();
            $end = Carbon::parse($data['end_date'])->startOfDay();

            $isHalfDay = (bool) ($data['is_half_day'] ?? false);

            $this->validateApplication(
                $user,
                $start,
                $end,
                $leaveType,
                $isHalfDay
            );

            $totalDays = $this->calculationService->calculate(
                $user,
                $start,
                $end,
                $isHalfDay
            );

            if ($totalDays <= 0) {
                throw ValidationException::withMessages([
                    'start_date' => 'No eligible leave days found in the selected period.',
                ]);
            }

            $this->calculationService
                ->validateMaximumDays($totalDays);

            $this->validateBalance(
                $user,
                $leaveType,
                $totalDays,
                $start->year
            );

            $attachmentPath = $attachment
                ? $attachment->store('leave-attachments', 'public')
                : null;

            try {
                $application = LeaveApplication::create([
                    'employee_id' => $user->id,
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    'total_days' => $totalDays,
                    'is_half_day' => $isHalfDay,
                    'half_day_type' => $isHalfDay
                        ? ($data['half_day_type'] ?? null)
                        : null,
                    'reason' => $data['reason'],
                    'attachment' => $attachmentPath,
                    'status' => 'pending',
                    'applied_at' => now(),
                ]);

                // Initialize existing multi-level approval workflow.
                $this->approvalService
                    ->initializeApprovalWorkflow($application);

                // Reserve balance for paid leave.
                $this->balanceService->reserve($application);

                return $application;
            } catch (\Throwable $exception) {
                if ($attachmentPath) {
                    Storage::disk('public')->delete($attachmentPath);
                }

                throw $exception;
            }
        }, 3);
    }

    /**
     * Validate leave application.
     */
    protected function validateApplication(
        User $user,
        Carbon $start,
        Carbon $end,
        LeaveType $leaveType,
        bool $isHalfDay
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

        if ($isHalfDay && !$start->isSameDay($end)) {
            throw ValidationException::withMessages([
                'end_date' => 'Half-day leave must be for a single day.',
            ]);
        }

        if ($isHalfDay && empty(request()->input('half_day_type'))) {
            throw ValidationException::withMessages([
                'half_day_type' => 'Please select first half or second half.',
            ]);
        }

        if ($this->hasOverlappingLeave($user, $start, $end)) {
            throw ValidationException::withMessages([
                'start_date' => 'You already have a pending or approved leave application in this date range.',
            ]);
        }

        // A full-day leave cannot overlap existing attendance.
        // For half-day leave, attendance needs a more specific
        // first-half/second-half time comparison.
        if (!$isHalfDay && Attendance::query()
            ->where('user_id', $user->id)
            ->whereNotNull('check_in')
            ->whereBetween('date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->exists()
        ) {
            throw ValidationException::withMessages([
                'start_date' => 'You cannot apply for leave on a date where you have already checked in.',
            ]);
        }

        if ($this->calculationService->isPureWeekendLeave(
            $start,
            $end,
            $user
        )) {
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
    }

    /**
     * Check available balance before submitting.
     */
    protected function validateBalance(
        User $user,
        LeaveType $leaveType,
        float $days,
        int $year
    ): void {
        if (!$this->balanceService->hasSufficientBalance(
            $user,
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
     * Check overlapping pending/approved applications.
     */
    public function hasOverlappingLeave(
        User $user,
        Carbon $start,
        Carbon $end,
        ?int $exceptId = null
    ): bool {
        return LeaveApplication::query()
            ->where('employee_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->when(
                $exceptId,
                fn ($query) => $query->where('id', '!=', $exceptId)
            )
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();
    }

    /**
     * Approve an application.
     */
    public function approve(
        LeaveApplication $application,
        User $reviewer,
        ?string $comments = null
    ): void {
        DB::transaction(function () use (
            $application,
            $reviewer,
            $comments
        ) {
            $application = LeaveApplication::query()
                ->with('leaveType')
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending applications can be approved.',
                ]);
            }

            if ($application->approvals()->exists()) {
                $this->approvalService->processApproval(
                    $application,
                    $reviewer,
                    'approve',
                    $comments
                );

                $application->refresh();

                // Only transition balance on final approval.
                if ($application->status === 'approved') {
                    $this->balanceService->approve($application);

                    $application->update([
                        'reviewed_by' => $reviewer->id,
                        'reviewed_at' => now(),
                        'review_comments' => $comments,
                    ]);
                }

                return;
            }

            // Direct admin approval when no workflow exists.
            $application->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_comments' => $comments,
            ]);

            $this->balanceService->approve($application);
        }, 3);
    }

    /**
     * Reject an application.
     */
    public function reject(
        LeaveApplication $application,
        User $reviewer,
        string $comments
    ): void {
        DB::transaction(function () use (
            $application,
            $reviewer,
            $comments
        ) {
            $application = LeaveApplication::query()
                ->with('leaveType')
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending applications can be rejected.',
                ]);
            }

            if ($application->approvals()->exists()) {
                $this->approvalService->processApproval(
                    $application,
                    $reviewer,
                    'reject',
                    $comments
                );

                $application->refresh();

                if ($application->status !== 'rejected') {
                    return;
                }
            } else {
                $application->update([
                    'status' => 'rejected',
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                    'review_comments' => $comments,
                ]);
            }

            $this->balanceService->release($application);
        }, 3);
    }

    /**
     * Cancel employee's own pending application.
     */
    public function cancel(
        LeaveApplication $application,
        User $user
    ): void {
        DB::transaction(function () use ($application, $user) {
            $application = LeaveApplication::query()
                ->with('leaveType')
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($application->employee_id !== $user->id) {
                abort(403, 'You cannot cancel another employee\'s leave.');
            }

            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending leave applications can be cancelled.',
                ]);
            }

            $application->update([
                'status' => 'cancelled',
            ]);

            $this->balanceService->release($application);
        }, 3);
    }

    /**
     * Revert approved leave to pending.
     */
    public function revert(
        LeaveApplication $application
    ): void {
        DB::transaction(function () use ($application) {
            $application = LeaveApplication::query()
                ->with('leaveType')
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (!$this->canRevert($application)) {
                throw ValidationException::withMessages([
                    'status' => 'This leave application cannot be reverted.',
                ]);
            }

            if ($application->approvals()->exists()) {
                // Reset workflow only through a dedicated workflow
                // operation; do not blindly reset every approval layer.
                $this->approvalService
                    ->resetWorkflow($application);
            }

            $application->update([
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_comments' => null,
            ]);

            $this->balanceService->revert($application);
        }, 3);
    }

    /**
     * Determine whether an approved leave can be reverted.
     */
    public function canRevert(
        LeaveApplication $application
    ): bool {
        return $application->status === 'approved'
            && $application->start_date->isAfter(today());
    }

    public function processWorkflowAction(
    LeaveApplication $application,
    User $user,
    string $action,
    ?string $comments = null
): void {
    if (!in_array($action, ['approve', 'reject'], true)) {
        throw ValidationException::withMessages([
            'action' => 'Invalid approval action.',
        ]);
    }

    if (!$this->approvalService->canApprove($application, $user)) {
        abort(403, 'You are not authorized to perform this action.');
    }

    if ($action === 'approve') {
        $this->approve($application, $user, $comments);
        return;
    }

    $this->reject(
        $application,
        $user,
        $comments ?: 'Rejected'
    );
}
}
