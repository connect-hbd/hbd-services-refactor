<?php

namespace App\Services\Leave;

use App\Models\hrm\Holiday;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Validation\ValidationException;

class LeaveCalculationService
{
    /**
     * Calculate payable leave days.
     */
    public function calculate(
        User $user,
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
            if (!$start->isSameDay($end)) {
                throw ValidationException::withMessages([
                    'end_date' => 'Half-day leave must be for a single day.',
                ]);
            }

            return 0.5;
        }

        $weekendDays = $this->getWeekendDays($user);

        $holidays = $this->getHolidayDates($start, $end);

        $workingDays = 0;
        $sandwichedWeekends = 0;

        $period = CarbonPeriod::create($start, $end);

        $dates = collect($period)->values();

        foreach ($dates as $date) {
            $dateKey = $date->format('Y-m-d');

            $isWeekend = in_array($date->dayOfWeek, $weekendDays);
            $isHoliday = in_array($dateKey, $holidays);

            if (!$isWeekend && !$isHoliday) {
                $workingDays++;
            }
        }

        // Preserve your original sandwich-weekend rule:
        // Weekend days between the first and last working leave day
        // count as leave days.
        $workingDates = $dates->filter(function ($date) use (
            $weekendDays,
            $holidays
        ) {
            return !in_array($date->dayOfWeek, $weekendDays)
                && !in_array($date->format('Y-m-d'), $holidays);
        });

        if ($workingDates->isEmpty()) {
            return 0;
        }

        $first = $workingDates->first();
        $last = $workingDates->last();

        foreach (CarbonPeriod::create(
            $first->copy()->addDay(),
            $last->copy()->subDay()
        ) as $date) {
            if (in_array($date->dayOfWeek, $weekendDays)) {
                $sandwichedWeekends++;
            }
        }

        return (float) ($workingDays + $sandwichedWeekends);
    }

    /**
     * Check if the entire requested period contains weekends only.
     */
    public function isPureWeekendLeave(
        Carbon $start,
        Carbon $end,
        User $user
    ): bool {
        $weekendDays = $this->getWeekendDays($user);

        foreach (CarbonPeriod::create($start, $end) as $date) {
            if (!in_array($date->dayOfWeek, $weekendDays)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get employee weekend days.
     *
     * Carbon dayOfWeek:
     * Sunday = 0
     * Monday = 1
     * ...
     * Saturday = 6
     */
    public function getWeekendDays(User $user): array
    {
        $days = $user->weekend_days;

        if (is_string($days)) {
            $days = json_decode($days, true);
        }

        if (!is_array($days)) {
            return [5, 6];
        }

        return array_map('intval', $days);
    }

    /**
     * Get active holiday dates within a range.
     */
    public function getHolidayDates(
        Carbon $start,
        Carbon $end
    ): array {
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
            ->flatMap(function ($holiday) use ($start, $end) {
                $holidayStart = Carbon::parse($holiday->date);
                $holidayEnd = $holiday->is_multi_day && $holiday->end_date
                    ? Carbon::parse($holiday->end_date)
                    : $holidayStart->copy();

                $holidayStart = $holidayStart->max($start);
                $holidayEnd = $holidayEnd->min($end);

                return collect(
                    CarbonPeriod::create($holidayStart, $holidayEnd)
                )->map(fn ($date) => $date->toDateString());
            })
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Check if requested leave overlaps public holidays.
     */
    public function hasPublicHoliday(
        Carbon $start,
        Carbon $end
    ): bool {
        return !empty($this->getHolidayDates($start, $end));
    }

    /**
     * Get holiday validation message.
     */
    public function getHolidayErrorMessage(
        Carbon $start,
        Carbon $end
    ): string {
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

        $names = $holidays->map(function ($holiday) {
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
     * Validate maximum consecutive leave days.
     */
    public function validateMaximumDays(float $totalDays): void
    {
        $maximum = (int) setting('max_consecutive_days', 15);

        if ($totalDays > $maximum) {
            throw ValidationException::withMessages([
                'end_date' => "You cannot apply for more than {$maximum} consecutive working days.",
            ]);
        }
    }
}
