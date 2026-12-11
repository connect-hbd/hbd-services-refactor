<?php

namespace App\Services\Leave;

use App\Models\hrm\Leave\LeaveApplication;
use App\Models\User;

class LeaveApprovalService
{
    /**
     * Users with either review permission may act on leave applications.
     */
    public function isApprover(User $user): bool
    {
        return $this->canApprove($user)
            || $this->canReject($user);
    }

    public function canApprove(User $user): bool
    {
        return $user->can('leave-application.approve')
            || $user->can('leave-application.manage');
    }

    public function canReject(User $user): bool
    {
        return $user->can('leave-application.reject')
            || $user->can('leave-application.manage');
    }
}
