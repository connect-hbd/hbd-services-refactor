<?php

namespace App\Services\Leave;

use App\Models\hrm\Leave\LeaveApplication;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class LeaveCalendarService
{
    /**
     * Retrieve and format leave events for the calendar.
     */
    public function getCalendarLeaves(array $filters = []): array
    {
        return LeaveApplication::query()
            ->with([
                'employee.currentEmployment',
                'leaveType:id,name',
            ])
            ->whereIn('status', [
                LeaveApplication::STATUS_APPROVED,
                LeaveApplication::STATUS_PENDING,
            ])
            ->when(
                ! empty($filters['department_id']),
                fn (Builder $query) => $query->whereHas(
                    'employee.currentEmployment',
                    fn (Builder $employment) => $employment->where(
                        'department_id',
                        $filters['department_id']
                    )
                )
            )
            ->when(
                ! empty($filters['team_id']),
                fn (Builder $query) => $query->whereHas(
                    'employee.currentEmployment',
                    fn (Builder $employment) => $employment->where(
                        'team_id',
                        $filters['team_id']
                    )
                )
            )
            ->when(
                ! empty($filters['start']) && ! empty($filters['end']),
                fn (Builder $query) => $query->whereDate(
                    'start_date',
                    '<',
                    Carbon::parse($filters['end'])->toDateString()
                )->whereDate(
                    'end_date',
                    '>=',
                    Carbon::parse($filters['start'])->toDateString()
                )
            )
            ->orderBy('start_date')
            ->get()
            ->map(fn (LeaveApplication $leave) => $this->formatEvent($leave))
            ->values()
            ->all();
    }

    /**
     * Format a leave application for FullCalendar.
     */
    protected function formatEvent(LeaveApplication $leave): array
    {
        $isPending = $leave->status === LeaveApplication::STATUS_PENDING;

        return [
            'id' => $leave->id,
            'title' => sprintf(
                '%s - %s',
                $leave->employee?->full_name ?? 'Unknown Employee',
                $leave->leaveType?->name ?? 'Leave'
            ),
            'start' => $leave->start_date->toDateString(),
            // FullCalendar treats the end date as exclusive.
            'end' => $leave->end_date->copy()->addDay()->toDateString(),
            'backgroundColor' => $isPending ? '#f59e0b' : '#1968b2',
            'borderColor' => $isPending ? '#f59e0b' : '#1968b2',
            'textColor' => '#ffffff',
            'extendedProps' => [
                'employee_id' => $leave->employee_id,
                'employee' => $leave->employee?->full_name,
                'leave_type' => $leave->leaveType?->name,
                'total_days' => (float) $leave->total_days,
                'status' => ucfirst($leave->status),
                'reason' => $leave->reason,
                'is_half_day' => $leave->is_half_day,
            ],
        ];
    }
}
