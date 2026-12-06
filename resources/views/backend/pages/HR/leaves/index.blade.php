@extends('backend.layouts.app')

@section('content')
<div
    x-data="leaveApplicationsPage({
        employees: @js($employees->map(fn($e) => ['id' => $e->id, 'name' => $e->name, 'code' => $e->employee_id])),
        selectedEmployeeId: @js(request('employee_id')),
        routes: {
            approveTemplate: @js(route('leave-applications.approve', ':id')),
            rejectTemplate: @js(route('leave-applications.reject', ':id')),
            revertTemplate: @js(route('leave-applications.revert', ':id')),
        }
    })"
    class="min-h-screen bg-gray-50 dark:bg-gray-950 py-8"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        {{-- Success Banner --}}
        @if (session('success'))
            <div class="p-4 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/70 rounded-2xl flex items-center justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <p class="text-sm font-medium text-emerald-800 dark:text-emerald-200">
                        {{ session('success') }}
                    </p>
                </div>
            </div>
        @endif

        {{-- Validation Errors --}}
        @if ($errors->any())
            <div class="p-4 bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800/70 rounded-2xl text-red-800 dark:text-red-200 text-sm">
                <p class="font-semibold mb-1">Please fix the following errors:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Main Card --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-xs border border-gray-200/80 dark:border-gray-800 overflow-visible">

            {{-- Header + Filters --}}
            <div class="p-6 border-b border-gray-200 dark:border-gray-800">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3">
                            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                                Leave Applications
                            </h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                {{ $applications->where('status', 'pending')->count() }} Pending
                            </span>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            Showing {{ $applications->firstItem() ?? 0 }}–{{ $applications->lastItem() ?? 0 }} of {{ $applications->total() }} total applications
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('leaves.calendar') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold bg-[#1968b2] hover:bg-[#155b9d] text-white shadow-xs transition"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            Team Calendar
                        </a>
                    </div>
                </div>

                {{-- Filter Bar --}}
                <form x-ref="filterForm" method="GET" class="mt-6 grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4 items-end">
                    {{-- Status --}}
                    <div>
                        <label for="filter-status" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Status
                        </label>
                        <select
                            id="filter-status"
                            name="status"
                            @change="$refs.filterForm.submit()"
                            class="h-11 w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800/80 px-3.5 text-sm text-gray-900 dark:text-white focus:border-[#1968b2] focus:ring-2 focus:ring-[#1968b2]/20 outline-none transition"
                        >
                            <option value="">All Statuses</option>
                            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $val => $label)
                                <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Searchable Employee Dropdown --}}
                    <div class="relative" @click.outside="employeeOpen = false">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Employee
                        </label>
                        <input type="hidden" name="employee_id" :value="selectedEmployeeId ?? ''">

                        <button
                            type="button"
                            @click="toggleEmployeeDropdown()"
                            class="h-11 w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800/80 px-3.5 text-left text-sm text-gray-900 dark:text-white flex items-center justify-between gap-2 focus:border-[#1968b2] focus:ring-2 focus:ring-[#1968b2]/20 outline-none transition"
                        >
                            <span class="truncate" x-text="selectedEmployeeLabel"></span>
                            <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': employeeOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            x-show="employeeOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            class="absolute z-40 mt-1.5 w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-xl overflow-hidden"
                        >
                            <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                                <input
                                    type="text"
                                    x-ref="employeeSearch"
                                    x-model="employeeQuery"
                                    placeholder="Search name or employee ID..."
                                    class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-[#1968b2] outline-none"
                                >
                            </div>

                            <div class="max-h-56 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-800/60">
                                <button
                                    type="button"
                                    @click="selectEmployee(null)"
                                    class="w-full px-3.5 py-2.5 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-800/70 transition flex items-center justify-between"
                                    :class="!selectedEmployeeId ? 'bg-[#1968b2]/10 text-[#1968b2] dark:text-sky-400 font-medium' : 'text-gray-700 dark:text-gray-300'"
                                >
                                    <span>All Employees</span>
                                </button>

                                <template x-for="emp in filteredEmployees" :key="emp.id">
                                    <button
                                        type="button"
                                        @click="selectEmployee(emp.id)"
                                        class="w-full px-3.5 py-2.5 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-800/70 transition"
                                        :class="String(selectedEmployeeId) === String(emp.id) ? 'bg-[#1968b2]/10 text-[#1968b2] dark:text-sky-400 font-medium' : 'text-gray-800 dark:text-gray-200'"
                                    >
                                        <div x-text="emp.name"></div>
                                        <div class="text-xs text-gray-400" x-text="emp.code"></div>
                                    </button>
                                </template>

                                <div x-show="filteredEmployees.length === 0" class="px-4 py-6 text-center text-sm text-gray-400">
                                    No matching employees
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Leave Type --}}
                    <div>
                        <label for="filter-leave-type" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Leave Type
                        </label>
                        <select
                            id="filter-leave-type"
                            name="leave_type_id"
                            @change="$refs.filterForm.submit()"
                            class="h-11 w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800/80 px-3.5 text-sm text-gray-900 dark:text-white focus:border-[#1968b2] focus:ring-2 focus:ring-[#1968b2]/20 outline-none transition"
                        >
                            <option value="">All Leave Types</option>
                            @foreach ($leaveTypes as $type)
                                <option value="{{ $type->id }}" @selected((string) request('leave_type_id') === (string) $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Reset --}}
                    <div class="flex justify-end">
                        @if (request()->hasAny(['status', 'employee_id', 'leave_type_id']))
                            <a
                                href="{{ route('leave-applications.index') }}"
                                class="h-11 inline-flex items-center justify-center px-4 rounded-xl text-sm font-medium border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
                            >
                                Reset Filters
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Table --}}
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/80 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-800 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <th class="px-6 py-3.5">#</th>
                            <th class="px-6 py-3.5">Employee</th>
                            <th class="px-6 py-3.5">Leave Type</th>
                            <th class="px-6 py-3.5">Dates</th>
                            <th class="px-6 py-3.5 text-center">Duration</th>
                            <th class="px-6 py-3.5">Applied On</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800/80 text-sm">
                        @forelse ($applications as $app)
                            <tr class="transition {{ $app->status === 'pending' ? 'bg-amber-50/40 dark:bg-amber-950/15 hover:bg-amber-50/70 dark:hover:bg-amber-950/25' : 'hover:bg-gray-50/80 dark:hover:bg-gray-800/40' }}">
                                <td class="px-6 py-4 text-gray-400 font-mono text-xs">
                                    {{ $loop->iteration + $applications->perPage() * ($applications->currentPage() - 1) }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900 dark:text-white">
                                        {{ $app->employee->name ?? 'Unknown Employee' }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        ID: {{ $app->employee->employee_id ?? 'N/A' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-400/20">
                                        {{ $app->leaveType->name ?? 'Unknown Type' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900 dark:text-gray-100">
                                        {{ $app->start_date->format('d M Y') }}
                                        @if (!$app->start_date->isSameDay($app->end_date))
                                            <span class="text-gray-400 mx-1">→</span>
                                            {{ $app->end_date->format('d M Y') }}
                                        @endif
                                    </div>
                                    @if ($app->is_half_day)
                                        <span class="inline-flex mt-1 px-2 py-0.5 text-[11px] font-medium rounded-md bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                                            Half Day · {{ ucfirst(str_replace('_', ' ', $app->half_day_type)) }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <span class="text-lg font-bold text-[#1968b2] dark:text-sky-400">
                                        {{ $app->total_days }}
                                    </span>
                                    <span class="block text-[11px] text-gray-400">
                                        {{ Str::plural('day', $app->total_days) }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="text-gray-900 dark:text-gray-200 font-medium">
                                        {{ $app->applied_at->format('d M Y') }}
                                    </div>
                                    <div class="text-xs text-gray-400">
                                        {{ $app->applied_at->diffForHumans() }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    @php
                                        $badgeClasses = match($app->status) {
                                            'pending'   => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-400/20',
                                            'approved'  => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-400/20',
                                            'rejected'  => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-950/60 dark:text-red-300 dark:ring-red-400/20',
                                            default     => 'bg-gray-100 text-gray-700 ring-gray-500/20 dark:bg-gray-800 dark:text-gray-300',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset {{ $badgeClasses }}">
                                        {{ ucfirst($app->status) }}
                                    </span>

                                    @if ($app->review_comments)
                                        <p class="mt-1.5 max-w-48 mx-auto truncate text-xs text-gray-500 dark:text-gray-400" title="{{ $app->review_comments }}">
                                            “{{ $app->review_comments }}”
                                        </p>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('leave-applications.show', $app) }}"
                                            title="View Details"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </a>

                                        @if (auth()->user()->role === 'super_admin' || auth()->user()->can('approve_leave_applications'))
                                            @if ($app->status === 'pending')
                                                <button
                                                    type="button"
                                                    title="Approve"
                                                    @click="openActionModal('approve', @js([
                                                        'id' => $app->id,
                                                        'employee' => $app->employee->name ?? 'Unknown',
                                                        'leaveType' => $app->leaveType->name ?? 'Unknown',
                                                        'days' => $app->total_days,
                                                    ]))"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300 dark:hover:bg-emerald-900/60 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    title="Reject"
                                                    @click="openActionModal('reject', @js([
                                                        'id' => $app->id,
                                                        'employee' => $app->employee->name ?? 'Unknown',
                                                        'leaveType' => $app->leaveType->name ?? 'Unknown',
                                                        'days' => $app->total_days,
                                                    ]))"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-700 hover:bg-red-100 dark:bg-red-950/60 dark:text-red-300 dark:hover:bg-red-900/60 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            @endif

                                            @if ($app->status === 'approved' && $app->start_date->isAfter(today()))
                                                <button
                                                    type="button"
                                                    title="Revert to Pending"
                                                    @click="openActionModal('revert', @js([
                                                        'id' => $app->id,
                                                        'employee' => $app->employee->name ?? 'Unknown',
                                                        'leaveType' => $app->leaveType->name ?? 'Unknown',
                                                        'days' => $app->total_days,
                                                    ]))"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-950/60 dark:text-amber-300 dark:hover:bg-amber-900/60 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a4 4 0 0 1 0 8h-1m0 0 3-3m-3 3 3 3M3 10l3-3m-3 3 3 3" />
                                                    </svg>
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center text-gray-400 dark:text-gray-500">
                                    <svg class="w-12 h-12 mx-auto mb-3 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <p class="text-base font-medium text-gray-600 dark:text-gray-400">No leave applications found</p>
                                    <p class="text-xs mt-1">Try adjusting your filters or check back later.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination & Per-Page --}}
            <div class="px-6 py-4 bg-gray-50/70 dark:bg-gray-800/40 border-t border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                @if ($applications->total() >= 10)
                    <form method="GET" class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        @foreach (request()->except(['per_page', 'page']) as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <label for="per_page">Show</label>
                        <select
                            id="per_page"
                            name="per_page"
                            @change="$el.form.submit()"
                            class="rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-2.5 py-1 text-sm text-gray-900 dark:text-white focus:border-[#1968b2] outline-none"
                        >
                            @foreach ([10, 20, 50, 100] as $size)
                                <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }}</option>
                            @endforeach
                        </select>
                        <span>entries</span>
                    </form>
                @endif

                <div>
                    {{ $applications->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Reusable Action Modal (Approve / Reject / Revert) --}}
    <x-ui.modal x-model="modalOpen" max-width="max-w-md">
        <form :action="currentActionUrl" method="POST" class="p-6 space-y-5">
            @csrf

            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white" x-text="modalTitle"></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        <span class="font-medium text-gray-800 dark:text-gray-200" x-text="reviewApp.employee"></span>
                        · <span x-text="reviewApp.leaveType"></span>
                        (<span x-text="reviewApp.days"></span> <span x-text="reviewApp.days === 1 ? 'day' : 'days'"></span>)
                    </p>
                </div>

                <button
                    type="button"
                    @click="modalOpen = false"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-600 transition"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div>
                <label for="review_comments" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                    Review Comments <span class="normal-case font-normal text-gray-400">(optional)</span>
                </label>
                <textarea
                    id="review_comments"
                    name="review_comments"
                    rows="3"
                    x-model="reviewComments"
                    placeholder="Add a note for the employee..."
                    class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/80 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-[#1968b2] focus:ring-2 focus:ring-[#1968b2]/20 outline-none transition"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    @click="modalOpen = false"
                    class="px-4 py-2.5 rounded-xl text-sm font-medium border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-xs transition cursor-pointer"
                    :class="submitButtonClass"
                    x-text="submitLabel"
                ></button>
            </div>
        </form>
    </x-ui.modal>
</div>

@pushonce('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('leaveApplicationsPage', ({ employees, selectedEmployeeId, routes }) => ({
            employees,
            selectedEmployeeId: selectedEmployeeId || null,
            employeeOpen: false,
            employeeQuery: '',
            modalOpen: false,
            actionType: 'approve',
            reviewComments: '',
            reviewApp: { id: null, employee: '', leaveType: '', days: 0 },

            get selectedEmployeeLabel() {
                if (!this.selectedEmployeeId) return 'All Employees';
                const match = this.employees.find(e => String(e.id) === String(this.selectedEmployeeId));
                return match ? `${match.name} (${match.code})` : 'All Employees';
            },

            get filteredEmployees() {
                const q = this.employeeQuery.trim().toLowerCase();
                if (!q) return this.employees;
                return this.employees.filter(e =>
                    e.name.toLowerCase().includes(q) ||
                    String(e.code || '').toLowerCase().includes(q)
                );
            },

            toggleEmployeeDropdown() {
                this.employeeOpen = !this.employeeOpen;
                if (this.employeeOpen) {
                    this.$nextTick(() => this.$refs.employeeSearch?.focus());
                }
            },

            selectEmployee(id) {
                this.selectedEmployeeId = id;
                this.employeeOpen = false;
                this.$nextTick(() => this.$refs.filterForm?.submit());
            },

            openActionModal(type, app) {
                this.actionType = type;
                this.reviewApp = app;
                this.reviewComments = '';
                this.modalOpen = true;
            },

            get currentActionUrl() {
                if (!this.reviewApp.id) return '#';
                const map = {
                    approve: this.routes.approveTemplate,
                    reject: this.routes.rejectTemplate,
                    revert: this.routes.revertTemplate,
                };
                return (map[this.actionType] || '#').replace(':id', this.reviewApp.id);
            },

            get modalTitle() {
                return {
                    approve: 'Approve Leave Application',
                    reject: 'Reject Leave Application',
                    revert: 'Revert Leave to Pending',
                }[this.actionType] || 'Confirm Action';
            },

            get submitLabel() {
                return {
                    approve: 'Approve Leave',
                    reject: 'Reject Leave',
                    revert: 'Revert to Pending',
                }[this.actionType] || 'Confirm';
            },

            get submitButtonClass() {
                return {
                    approve: 'bg-emerald-600 hover:bg-emerald-700',
                    reject: 'bg-red-600 hover:bg-red-700',
                    revert: 'bg-amber-600 hover:bg-amber-700',
                }[this.actionType] || 'bg-[#1968b2] hover:bg-[#155b9d]';
            },
        }));
    });
</script>
@endpushonce

@endsection

