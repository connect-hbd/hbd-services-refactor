<?php

namespace App\Services\Leave;

use App\Models\hrm\Leave\LeaveApplication;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class LeaveCalendarService
{
    /**
     * Retrieve and format calendar leaves.
     */
    public function getCalendarLeaves(array $filters = []): array
    {
        return LeaveApplication::query()
            ->with([
                'employee:id,name,department_id,team_id',
                'leaveType:id,name',
            ])
            ->whereIn('status', ['approved', 'pending'])

            ->when(
                !empty($filters['department_id']),
                function (Builder $query) use ($filters) {
                    $query->whereHas('employee', function ($employee) use ($filters) {
                        $employee->where(
                            'department_id',
                            $filters['department_id']
                        );
                    });
                }
            )

            ->when(
                !empty($filters['team_id']),
                function (Builder $query) use ($filters) {
                    $query->whereHas('employee', function ($employee) use ($filters) {
                        $employee->where(
                            'team_id',
                            $filters['team_id']
                        );
                    });
                }
            )

            ->when(
                !empty($filters['start']) && !empty($filters['end']),
                function (Builder $query) use ($filters) {
                    $query->whereDate(
                        'start_date',
                        '<',
                        Carbon::parse($filters['end'])->toDateString()
                    )->whereDate(
                        'end_date',
                        '>=',
                        Carbon::parse($filters['start'])->toDateString()
                    );
                }
            )

            ->orderBy('start_date')
            ->get()
            ->map(fn ($leave) => $this->formatEvent($leave))
            ->values()
            ->all();
    }

    /**
     * Format leave application for FullCalendar.
     */
    protected function formatEvent(
        LeaveApplication $leave
    ): array {
        $isPending = $leave->status === 'pending';

        return [
            'id' => $leave->id,

            'title' => sprintf(
                '%s - %s',
                $leave->employee?->name ?? 'Unknown Employee',
                $leave->leaveType?->name ?? 'Leave'
            ),

            'start' => $leave->start_date->toDateString(),

            // FullCalendar uses an exclusive end date.
            'end' => $leave->end_date
                ->copy()
                ->addDay()
                ->toDateString(),

            'backgroundColor' => $isPending
                ? '#f59e0b'
                : '#00B795',

            'borderColor' => $isPending
                ? '#f59e0b'
                : '#00B795',

            'textColor' => '#ffffff',

            'extendedProps' => [
                'employee_id' => $leave->employee_id,
                'employee' => $leave->employee?->name,
                'leave_type' => $leave->leaveType?->name,
                'total_days' => (float) $leave->total_days,
                'status' => ucfirst($leave->status),
                'reason' => $leave->reason,
                'is_half_day' => $leave->is_half_day,
            ],
        ];
    }
}
