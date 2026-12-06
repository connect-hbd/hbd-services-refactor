<?php

namespace App\Services\Leave;

use App\Models\hrm\Leave\LeaveApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveApprovalService
{
    /**
     * Get applications awaiting the current user's approval.
     */
    public function getPendingApplications(User $user): Builder
    {
        return LeaveApplication::query()
            ->with([
                'employee:id,name',
                'leaveType:id,name',
                'approvals',
            ])
            ->where('status', 'pending')
            ->whereHas('approvals', function ($query) use ($user) {
                $query->where('status', 'pending')
                    ->where(function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->orWhere('fallback_user_id', $user->id);
                    })
                    ->whereRaw(
                        'layer_level = (
                            SELECT MIN(la2.layer_level)
                            FROM leave_application_approvals AS la2
                            WHERE la2.leave_application_id =
                                leave_application_approvals.leave_application_id
                            AND la2.status = ?
                        )',
                        ['pending']
                    );
            })
            ->latest('created_at');
    }

    /**
     * Check whether user belongs to the approval workflow.
     *
     * Includes current and previous approvers.
     */
    public function isInWorkflow(
        LeaveApplication $application,
        User $user
    ): bool {
        return $application->approvals()
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere('fallback_user_id', $user->id);
            })
            ->exists();
    }

    /**
     * Determine whether user can approve the current layer.
     */
    public function canApprove(
        LeaveApplication $application,
        User $user
    ): bool {
        if ($application->status !== 'pending') {
            return false;
        }

        $pendingApproval = $application->approvals()
            ->where('status', 'pending')
            ->orderBy('layer_level')
            ->first();

        if (!$pendingApproval) {
            return false;
        }

        return $pendingApproval->user_id == $user->id
            || $pendingApproval->fallback_user_id == $user->id;
    }

    /**
     * Reset workflow when an approved application is reverted.
     *
     * IMPORTANT:
     * This resets existing approval records. If your workflow stores
     * additional audit or delegation data, preserve that history.
     */
    public function resetWorkflow(
        LeaveApplication $application
    ): void {
        DB::transaction(function () use ($application) {
            $application->approvals()
                ->update([
                    'status' => 'pending',
                    'acted_by' => null,
                    'acted_at' => null,
                    'comments' => null,
                ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | KEEP YOUR EXISTING METHODS HERE
    |--------------------------------------------------------------------------
    |
    | public function initializeApprovalWorkflow(
    |     LeaveApplication $application
    | ): void
    |
    | public function processApproval(
    |     LeaveApplication $application,
    |     User $user,
    |     string $action,
    |     ?string $comments = null
    | ): void
    |
    | Do not remove your existing implementations.
    */
}
