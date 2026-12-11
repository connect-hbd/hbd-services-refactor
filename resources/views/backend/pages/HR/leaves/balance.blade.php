@extends('backend.layouts.app')

@section('content')
    @php
        $years = range(now()->year, now()->year - 3);
    @endphp

    <div class="mx-auto max-w-5xl space-y-6 pb-12">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-neutral-800 dark:text-white">Leave Balance</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    {{ $employee->full_name }} &middot; {{ $year }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <form action="{{ role_route('role.leaves.balance') }}" method="GET" class="flex items-center gap-2">
                    <select name="year" onchange="this.form.submit()"
                        class="h-10 rounded-lg border border-neutral-300 bg-white px-3 text-sm font-medium text-neutral-700 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                        @foreach ($years as $option)
                            <option value="{{ $option }}" @selected((int) $year === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </form>

                <a href="{{ role_route('role.leave-applications.index') }}"
                    class="inline-flex h-10 items-center rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                    My Leaves
                </a>

                <a href="{{ role_route('role.leave-applications.create') }}"
                    class="inline-flex h-10 items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">
                    Apply for Leave
                </a>
            </div>
        </div>

        @if ($balances->isEmpty())
            <div class="rounded-2xl border border-neutral-200 bg-white p-10 text-center dark:border-neutral-800 dark:bg-neutral-900">
                <p class="text-sm font-medium text-neutral-500">No leave types are currently configured.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($balances as $balance)
                    <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-semibold text-neutral-900 dark:text-white">
                                    {{ $balance->leaveType?->name }}
                                </p>
                                <p class="mt-0.5 text-xs text-neutral-500">
                                    {{ $balance->leaveType?->is_paid ? 'Paid leave' : 'Unpaid leave' }}
                                </p>
                            </div>
                            <span class="rounded-md bg-neutral-100 px-2 py-1 text-[11px] font-semibold text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                                {{ $year }}
                            </span>
                        </div>

                        <p class="mt-4 text-3xl font-bold text-neutral-900 dark:text-white">
                            {{ number_format($balance->available, 1) }}
                            <span class="text-sm font-medium text-neutral-400">/ {{ number_format((float) $balance->total_allocated, 1) }} days</span>
                        </p>

                        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-neutral-100 dark:bg-neutral-800">
                            <div class="h-full rounded-full bg-brand-500" style="width: {{ $balance->consumed_percentage }}%"></div>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="rounded-lg bg-neutral-50 p-2 dark:bg-neutral-800/60">
                                <p class="font-semibold text-neutral-800 dark:text-neutral-200">{{ number_format((float) $balance->used, 1) }}</p>
                                <p class="text-neutral-500">Used</p>
                            </div>
                            <div class="rounded-lg bg-neutral-50 p-2 dark:bg-neutral-800/60">
                                <p class="font-semibold text-neutral-800 dark:text-neutral-200">{{ number_format((float) $balance->pending, 1) }}</p>
                                <p class="text-neutral-500">Pending</p>
                            </div>
                            <div class="rounded-lg bg-neutral-50 p-2 dark:bg-neutral-800/60">
                                <p class="font-semibold text-neutral-800 dark:text-neutral-200">{{ number_format($balance->available, 1) }}</p>
                                <p class="text-neutral-500">Available</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
