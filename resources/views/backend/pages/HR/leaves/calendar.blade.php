@extends('backend.layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-neutral-800 dark:text-white">Leave Calendar</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Approved and pending leaves across the organisation.
                </p>
            </div>

            <a href="{{ role_route('role.leave-applications.index') }}"
                class="inline-flex h-10 items-center rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                All Applications
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white p-4 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
            <form action="{{ role_route('role.leaves.calendar') }}" method="GET"
                class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <select name="department_id"
                    class="h-10 rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) ($filters['department_id'] ?? '') === (string) $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>

                <select name="team_id"
                    class="h-10 rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    <option value="">All Teams</option>
                    @foreach ($teams as $team)
                        <option value="{{ $team->id }}" @selected((string) ($filters['team_id'] ?? '') === (string) $team->id)>
                            {{ $team->name }}
                        </option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit"
                        class="inline-flex h-10 items-center rounded-lg bg-neutral-900 px-4 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-neutral-900">
                        Apply
                    </button>
                    <a href="{{ role_route('role.leaves.calendar') }}"
                        class="inline-flex h-10 items-center rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
            <div id="leave-calendar" class="min-h-[600px]"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const calendarEl = document.getElementById('leave-calendar');

            if (!calendarEl || typeof FullCalendar === 'undefined') {
                return;
            }

            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: 'auto',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,listMonth',
                },
                events: @json($leaves),
                eventTimeFormat: {
                    hour: 'numeric',
                    minute: '2-digit',
                    meridiem: 'short',
                },
                eventClick: function (info) {
                    const props = info.event.extendedProps;
                    alert(
                        info.event.title + '\n' +
                        'Status: ' + props.status + '\n' +
                        'Days: ' + props.total_days + '\n' +
                        'Reason: ' + (props.reason || '—')
                    );
                },
            });

            calendar.render();
        });
    </script>
@endpush
