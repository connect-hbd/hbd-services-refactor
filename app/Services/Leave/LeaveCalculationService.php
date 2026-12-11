<?php

namespace App\Services\Leave;

use App\Models\hrm\Employee;
use App\Models\hrm\Holiday;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Validation\ValidationException;

class LeaveCalculationService
{
    /**
     * Calculate the payable number of leave days between two dates.
     *
     * Weekends and public holidays are excluded. Weekend days that are
     * "sandwiched" between working leave days are counted as leave days.
     * A half-day request always counts as 0.5.
     */
    public function calculate(
        Employee $employee,
        Carbon $start,
        Carbon $end,
        bool $isHalfDay = false
    ): float {
        if ($start->gt($end)) {
            throw ValidationException::withMessages([
                'end_date' => 'End date must be after or equal to start date.',
            ]);
        }

        if ($isHalfDay) {
            if (! $start->isSameDay($end)) {
                throw ValidationException::withMessages([
                    'end_date' => 'Half-day leave must be for a single day.',
                ]);
            }

            return 0.5;
        }

        $weekendDays = $this->getWeekendDays($employee);
        $holidays = $this->getHolidayDates($start, $end);

        $dates = collect(CarbonPeriod::create($start, $end))->values();

        $workingDates = $dates->filter(function (Carbon $date) use (
            $weekendDays,
            $holidays
        ) {
            return ! in_array($date->dayOfWeek, $weekendDays, true)
                && ! in_array($date->toDateString(), $holidays, true);
        });

        if ($workingDates->isEmpty()) {
            return 0.0;
        }

        $workingDays = $workingDates->count();

        // Weekend days between the first and last working day count too.
        $first = $workingDates->first();
        $last = $workingDates->last();
        $sandwichedWeekends = 0;

        if ($first->lt($last)) {
            foreach (CarbonPeriod::create(
                $first->copy()->addDay(),
                $last->copy()->subDay()
            ) as $date) {
                if (in_array($date->dayOfWeek, $weekendDays, true)) {
                    $sandwichedWeekends++;
                }
            }
        }

        return (float) ($workingDays + $sandwichedWeekends);
    }

    /**
     * Determine whether the whole requested period is weekends only.
     */
    public function isPureWeekendLeave(
        Employee $employee,
        Carbon $start,
        Carbon $end
    ): bool {
        $weekendDays = $this->getWeekendDays($employee);

        foreach (CarbonPeriod::create($start, $end) as $date) {
            if (! in_array($date->dayOfWeek, $weekendDays, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve the employee's weekend days.
     *
     * Carbon dayOfWeek: Sunday = 0 ... Saturday = 6.
     */
    public function getWeekendDays(Employee $employee): array
    {
        $employment = $employee->relationLoaded('currentEmployment')
            ? $employee->currentEmployment
            : $employee->currentEmployment()->first();

        $days = $employment?->weekend_days;

        if (is_string($days)) {
            $days = json_decode($days, true);
        }

        if (! is_array($days) || $days === []) {
            return config('leave.default_weekend_days', [5, 6]);
        }

        return array_map('intval', $days);
    }

    /**
     * Get active holiday dates within a range.
     */
    public function getHolidayDates(Carbon $start, Carbon $end): array
    {
        return Holiday::query()
            ->active()
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('date', [
                    $start->toDateString(),
                    $end->toDateString(),
                ])->orWhere(function ($query) use ($start, $end) {
                    $query->where('is_multi_day', true)
                        ->where('date', '<=', $end->toDateString())
                        ->where('end_date', '>=', $start->toDateString());
                });
            })
            ->get(['date', 'end_date', 'is_multi_day'])
            ->flatMap(function (Holiday $holiday) use ($start, $end) {
                $holidayStart = Carbon::parse($holiday->date);
                $holidayEnd = $holiday->is_multi_day && $holiday->end_date
                    ? Carbon::parse($holiday->end_date)
                    : $holidayStart->copy();

                $holidayStart = $holidayStart->max($start);
                $holidayEnd = $holidayEnd->min($end);

                return collect(
                    CarbonPeriod::create($holidayStart, $holidayEnd)
                )->map(fn (Carbon $date) => $date->toDateString());
            })
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Check whether a requested period overlaps public holidays.
     */
    public function hasPublicHoliday(Carbon $start, Carbon $end): bool
    {
        return ! empty($this->getHolidayDates($start, $end));
    }

    /**
     * Build a human-readable holiday overlap error message.
     */
    public function getHolidayErrorMessage(Carbon $start, Carbon $end): string
    {
        $holidays = Holiday::query()
            ->active()
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('date', [
                    $start->toDateString(),
                    $end->toDateString(),
                ])->orWhere(function ($query) use ($start, $end) {
                    $query->where('is_multi_day', true)
                        ->where('date', '<=', $end->toDateString())
                        ->where('end_date', '>=', $start->toDateString());
                });
            })
            ->get();

        $names = $holidays->map(function (Holiday $holiday) {
            if ($holiday->is_multi_day && $holiday->end_date) {
                return sprintf(
                    '%s (%s - %s)',
                    $holiday->name,
                    Carbon::parse($holiday->date)->format('d M'),
                    Carbon::parse($holiday->end_date)->format('d M Y')
                );
            }

            return sprintf(
                '%s (%s)',
                $holiday->name,
                Carbon::parse($holiday->date)->format('d M Y')
            );
        })->implode(', ');

        return "Your leave period overlaps with public holiday(s): {$names}.";
    }

    /**
     * Enforce the maximum consecutive leave days.
     */
    public function validateMaximumDays(float $totalDays): void
    {
        $maximum = (int) config('leave.max_consecutive_days', 15);

        if ($maximum > 0 && $totalDays > $maximum) {
            throw ValidationException::withMessages([
                'end_date' => "You cannot apply for more than {$maximum} consecutive working days.",
            ]);
        }
    }
}
