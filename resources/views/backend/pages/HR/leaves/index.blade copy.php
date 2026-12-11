@extends('backend.layouts.app')

@section('content')
    @php
        $statusClasses = [
            'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400',
            'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400',
            'rejected' => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-400',
            'cancelled' => 'bg-neutral-100 text-neutral-600 ring-neutral-500/20 dark:bg-neutral-800 dark:text-neutral-300',
        ];
    @endphp

    <div
        x-data="{
            open: false,
            url: '',
            type: '',
            comments: '',
            showModal(actionUrl, actionType) {
                this.url = actionUrl;
                this.type = actionType;
                this.comments = '';
                this.open = true;
            },
            closeModal() {
                this.open = false;
                this.url = '';
                this.type = '';
                this.comments = '';
            },
            toggleAll(event) {
                document.querySelectorAll('.row-check').forEach((checkbox) => {
                    checkbox.checked = event.target.checked;
                });
            }
        }"
        class="space-y-6"
    >
        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-neutral-800 dark:text-white">Leave Applications</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Review, approve and track employee leave requests.
                </p>
            </div>

            <a href="{{ role_route('role.leave-applications.create') }}"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">
                Apply for Leave
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
            <form action="{{ role_route('role.leave-applications.index') }}" method="GET"
                class="grid grid-cols-1 gap-3 border-b border-neutral-100 p-4 sm:grid-cols-2 lg:grid-cols-6 dark:border-neutral-800">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Search employee..."
                    class="h-10 rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">

                <select name="employee_id"
                    class="h-10 rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    <option value="">All Employees</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) ($filters['employee_id'] ?? '') === (string) $employee->id)>
                            {{ $employee->full_name }}
                        </option>
                    @endforeach
                </select>

                <select name="leave_type_id"
                    class="h-10 rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    <option value="">All Leave Types</option>
                    @foreach ($leaveTypes as $leaveType)
                        <option value="{{ $leaveType->id }}" @selected((string) ($filters['leave_type_id'] ?? '') === (string) $leaveType->id)>
                            {{ $leaveType->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status"
                    class="h-10 rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    <option value="">All Status</option>
                    @foreach (['pending', 'approved', 'rejected', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>

                <div class="flex gap-2 sm:col-span-2">
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                        class="h-10 w-full rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"
                        class="h-10 w-full rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                </div>

                <div class="flex gap-2 lg:col-span-6">
                    <button type="submit"
                        class="inline-flex h-10 items-center rounded-lg bg-neutral-900 px-4 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-neutral-900">
                        Filter
                    </button>
                    <a href="{{ role_route('role.leave-applications.index') }}"
                        class="inline-flex h-10 items-center rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                        Reset
                    </a>
                </div>
            </form>

            @if ($canApprove)
                <form id="bulk-form" action="{{ role_route('role.leave-applications.bulk') }}" method="POST"
                    class="flex flex-col gap-2 border-b border-neutral-100 bg-neutral-50/60 p-4 sm:flex-row sm:items-center dark:border-neutral-800 dark:bg-white/[0.02]">
                    @csrf
                    <input type="text" name="review_comments" placeholder="Bulk review comment (optional)"
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-sm dark:border-neutral-700 dark:bg-neutral-900 dark:text-white sm:max-w-sm">
                    <button type="submit" name="action" value="approve"
                        onclick="return confirm('Approve all selected pending applications?')"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700">
                        Bulk Approve
                    </button>
                    <button type="submit" name="action" value="reject"
                        onclick="return confirm('Reject all selected pending applications?')"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-red-600 px-4 text-xs font-semibold text-white hover:bg-red-700">
                        Bulk Reject
                    </button>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] border-collapse text-left">
                    <thead class="border-b border-neutral-200 bg-neutral-50 dark:border-neutral-800 dark:bg-white/[0.02]">
                        <tr>
                            @if ($canApprove)
                                <th class="w-10 px-3 py-4">
                                    <input type="checkbox" @change="toggleAll($event)"
                                        class="h-4 w-4 rounded border-neutral-300 text-brand-600">
                                </th>
                            @endif
                            <th class="px-4 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Employee</th>
                            <th class="px-4 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Leave Type</th>
                            <th class="px-4 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Period</th>
                            <th class="px-4 py-4 text-center text-xs font-semibold uppercase tracking-wider text-neutral-500">Days</th>
                            <th class="px-4 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Applied</th>
                            <th class="px-4 py-4 text-center text-xs font-semibold uppercase tracking-wider text-neutral-500">Status</th>
                            <th class="px-4 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-100 dark:divide-white/[0.05]">
                        @forelse ($applications as $application)
                            <tr class="hover:bg-neutral-50/70 dark:hover:bg-white/[0.02]">
                                @if ($canApprove)
                                    <td class="px-3 py-4">
                                        @if ($application->isPending())
                                            <input type="checkbox" form="bulk-form" name="ids[]" value="{{ $application->id }}"
                                                class="row-check h-4 w-4 rounded border-neutral-300 text-brand-600">
                                        @endif
                                    </td>
                                @endif

                                <td class="px-4 py-4">
                                    <div class="text-sm font-semibold text-neutral-900 dark:text-white">
                                        {{ $application->employee?->full_name ?? '—' }}
                                    </div>
                                    <div class="text-xs text-neutral-500">
                                        {{ $application->employee?->currentEmployment?->designation?->name ?? '—' }}
                                    </div>
                                </td>

                                <td class="px-4 py-4">
                                    <div class="text-sm font-medium text-neutral-800 dark:text-neutral-200">
                                        {{ $application->leaveType?->name ?? '—' }}
                                    </div>
                                    @if ($application->is_half_day)
                                        <div class="text-xs text-amber-600">
                                            Half Day &middot; {{ ucwords(str_replace('_', ' ', (string) $application->half_day_type)) }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap">
                                    <div class="text-sm text-neutral-800 dark:text-neutral-200">
                                        {{ $application->start_date->format('d M Y') }}
                                        &rarr;
                                        {{ $application->end_date->format('d M Y') }}
                                    </div>
                                    <div class="max-w-[240px] truncate text-xs text-neutral-500">{{ $application->reason }}</div>
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <span class="inline-flex rounded-md bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                                        {{ rtrim(rtrim(number_format((float) $application->total_days, 2), '0'), '.') }}
                                    </span>
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap text-sm text-neutral-600 dark:text-neutral-400">
                                    {{ $application->applied_at?->format('d M Y') ?? '—' }}
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $statusClasses[$application->status] ?? '' }}">
                                        {{ $application->status }}
                                    </span>
                                </td>

                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ role_route('role.leave-applications.show', ['leaveApplication' => $application->id]) }}"
                                            title="View"
                                            class="rounded-lg p-2 text-neutral-500 hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-blue-500/10">
                                            View
                                        </a>

                                        @if ($application->isPending())
                                            <a href="{{ role_route('role.leave-applications.edit', ['leaveApplication' => $application->id]) }}"
                                                class="rounded-lg p-2 text-neutral-500 hover:bg-neutral-100 hover:text-neutral-800 dark:hover:bg-neutral-800">
                                                Edit
                                            </a>

                                            @if ($canApprove)
                                                <button type="button"
                                                    @click="showModal('{{ role_route('role.leave-applications.approve', ['leaveApplication' => $application->id]) }}', 'approve')"
                                                    class="rounded-lg p-2 text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10">
                                                    Approve
                                                </button>
                                                <button type="button"
                                                    @click="showModal('{{ role_route('role.leave-applications.reject', ['leaveApplication' => $application->id]) }}', 'reject')"
                                                    class="rounded-lg p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10">
                                                    Reject
                                                </button>
                                            @endif
                                        @endif

                                        @if ($application->isApproved() && $application->start_date->isAfter(today()) && $canApprove)
                                            <button type="button"
                                                @click="showModal('{{ role_route('role.leave-applications.revert', ['leaveApplication' => $application->id]) }}', 'revert')"
                                                class="rounded-lg p-2 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-500/10">
                                                Revert
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canApprove ? 8 : 7 }}" class="px-4 py-16 text-center">
                                    <p class="text-sm font-medium text-neutral-500">No leave applications found.</p>
                                    <p class="text-xs text-neutral-400">Try adjusting your filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($applications->hasPages())
                <div class="border-t border-neutral-200 px-4 py-3 dark:border-neutral-800">
                    {{ $applications->links() }}
                </div>
            @endif
        </div>

        {{-- Approve / Reject / Revert modal --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-[99999] overflow-y-auto">
            <div class="fixed inset-0 bg-neutral-950/50" @click="closeModal()"></div>

            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
                    <form :action="url" method="POST" class="p-6">
                        @csrf

                        <h3 class="text-base font-bold text-neutral-900 dark:text-white"
                            x-text="type === 'approve' ? 'Approve Application?' : type === 'reject' ? 'Reject Application?' : 'Revert Application?'"></h3>

                        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"
                            x-text="type === 'revert' ? 'This will move the approved leave back to pending.' : 'Add an optional review comment below.'"></p>

                        <div class="mt-4" x-show="type !== 'revert'">
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-neutral-500">
                                Review Comment
                            </label>
                            <textarea name="review_comments" x-model="comments" rows="3"
                                :required="type === 'reject'"
                                placeholder="Write your comment..."
                                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"></textarea>
                        </div>

                        <div class="mt-6 flex justify-end gap-2">
                            <button type="button" @click="closeModal()"
                                class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                                Cancel
                            </button>
                            <button type="submit"
                                class="rounded-lg px-4 py-2 text-sm font-semibold text-white"
                                :class="{
                                    'bg-emerald-600 hover:bg-emerald-700': type === 'approve',
                                    'bg-red-600 hover:bg-red-700': type === 'reject',
                                    'bg-amber-600 hover:bg-amber-700': type === 'revert'
                                }">
                                Confirm
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
