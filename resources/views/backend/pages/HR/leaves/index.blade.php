@extends('backend.layouts.app')

@section('content')
    
<div x-data="leaveManagement()" class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="mt-1 text-2xl font-bold text-neutral-900 dark:text-white">
                Leave Applications
            </h2>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                Manage and track employee leave applications.
            </p>
        </div>

        {{-- Employee Apply Button --}}
        <a href="#"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1968b2] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#145894] transition">
            <iconify-icon icon="lucide:plus" class="text-lg"></iconify-icon>
            Apply for Leave
        </a>
    </div>


    {{-- Application List Card --}}
    <div class="overflow-hidden rounded-2xl border border-neutral-200/80 dark:border-white/[0.06] bg-white dark:bg-neutral-900 shadow-sm">

        {{-- Search & Filters --}}
        <div class="p-4 sm:p-5 border-b border-neutral-100 dark:border-white/[0.06]">

            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">

                {{-- Search --}}
                <div class="relative w-full xl:max-w-sm">
                    <iconify-icon icon="lucide:search"
                        class="absolute left-3.5 top-3 text-neutral-400 text-lg"></iconify-icon>

                    <input type="text"
                        x-model="search"
                        placeholder="Search employee, leave type..."
                        class="h-10 w-full rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 pl-10 pr-4 text-sm text-neutral-800 dark:text-white outline-none focus:border-[#1968b2] focus:ring-2 focus:ring-[#1968b2]/10 transition">
                </div>


                {{-- Filters --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">

                   @include('backend.pages.HR.leaves.leave-filter')
                </div>
            </div>

            <div class="flex items-center justify-between mt-4">
                <div class="text-xs text-neutral-500 dark:text-neutral-400">
                    Showing
                    <span class="font-semibold text-neutral-900 dark:text-white"
                        x-text="filteredRows.length"></span>
                    applications
                </div>

                <button type="button"
                    @click="resetFilters()"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-[#1968b2] hover:underline">
                    <iconify-icon icon="lucide:refresh-ccw"></iconify-icon>
                    Reset Filters
                </button>
            </div>

        </div>


        {{-- Table --}}
        <div class="max-w-full overflow-x-auto">

            <table class="w-full text-left border-collapse">

                <thead class="bg-neutral-50/80 dark:bg-white/[0.02] border-b border-neutral-100 dark:border-white/[0.06]">
                    <tr>
                        <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Application</th>

                        <th x-show="canManage" class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Employee</th>

                        <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Leave Type</th>

                        <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Leave Period</th>

                        <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Days</th>

                        <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Applied On</th>

                        <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-neutral-500">Status</th>

                        <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-500">Action</th>
                    </tr>
                </thead>


                <tbody class="divide-y divide-neutral-100 dark:divide-white/[0.05]">

                    {{-- Empty State --}}
                    <template x-if="filteredRows.length === 0">
                        <tr>
                            <td :colspan="canManage ? 8 : 7" class="px-5 py-16 text-center">
                                <div class="flex flex-col items-center gap-2 text-neutral-400">
                                    <iconify-icon icon="lucide:calendar-x" class="text-4xl"></iconify-icon>
                                    <p class="text-sm font-medium">No leave applications found</p>
                                    <p class="text-xs">Try changing your search or filters.</p>
                                </div>
                            </td>
                        </tr>
                    </template>


                    {{-- Rows --}}
                    <template x-for="row in filteredRows" :key="row.id">
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-white/[0.015] transition-colors">

                            {{-- Application ID --}}
                            <td class="px-5 py-4">
                                <div class="font-semibold text-sm text-neutral-900 dark:text-white"
                                    x-text="'#LV-' + String(row.id).padStart(4, '0')"></div>

                                <div class="mt-1 text-xs text-neutral-400"
                                    x-text="row.is_half_day ? 'Half Day' : 'Full Day'"></div>
                            </td>


                            {{-- Employee --}}
                            <td x-show="canManage" class="px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-9 w-9 shrink-0 rounded-full bg-[#1968b2]/10 text-[#1968b2] flex items-center justify-center text-xs font-bold"
                                        x-text="row.employee.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()">
                                    </div>

                                    <div>
                                        <div class="text-sm font-medium text-neutral-900 dark:text-white"
                                            x-text="row.employee"></div>
                                        <div class="text-xs text-neutral-400"
                                            x-text="row.designation"></div>
                                    </div>
                                </div>
                            </td>


                            {{-- Leave Type --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <div :class="row.typeColor"
                                        class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0">
                                        <iconify-icon icon="lucide:calendar-days" class="text-base"></iconify-icon>
                                    </div>

                                    <div>
                                        <div class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                            x-text="row.leave_type"></div>

                                        <div x-show="row.is_half_day"
                                            class="text-xs text-amber-600 mt-0.5"
                                            x-text="row.half_day_type === 'first_half' ? 'First Half' : 'Second Half'">
                                        </div>
                                    </div>
                                </div>
                            </td>


                            {{-- Period --}}
                            <td class="px-5 py-4">
                                <div class="text-sm font-medium text-neutral-800 dark:text-neutral-200 whitespace-nowrap"
                                    x-text="row.start_date + ' - ' + row.end_date"></div>
                                <div class="text-xs text-neutral-400 mt-1"
                                    x-text="row.reason"></div>
                            </td>


                            {{-- Total Days --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-lg bg-blue-50 dark:bg-blue-500/10 px-2.5 py-1 text-sm font-semibold text-blue-700 dark:text-blue-400"
                                    x-text="row.total_days + ' Days'"></span>
                            </td>


                            {{-- Applied Date --}}
                            <td class="px-5 py-4">
                                <span class="text-sm text-neutral-600 dark:text-neutral-400 whitespace-nowrap"
                                    x-text="row.applied_at"></span>
                            </td>


                            {{-- Status --}}
                            <td class="px-5 py-4">
                                <span :class="{
                                    'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400': row.status === 'pending',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400': row.status === 'approved',
                                    'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400': row.status === 'rejected',
                                    'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300': row.status === 'cancelled'
                                }"
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold capitalize whitespace-nowrap">

                                    <span class="h-1.5 w-1.5 rounded-full"
                                        :class="{
                                            'bg-amber-500': row.status === 'pending',
                                            'bg-emerald-500': row.status === 'approved',
                                            'bg-red-500': row.status === 'rejected',
                                            'bg-neutral-500': row.status === 'cancelled'
                                        }"></span>

                                    <span x-text="row.status"></span>
                                </span>
                            </td>


                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex justify-end items-center gap-1.5">

                                    {{-- View --}}
                                    <button type="button"
                                        @click="viewApplication(row)"
                                        title="View Application"
                                        class="h-8 w-8 flex items-center justify-center rounded-lg text-neutral-500 hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-blue-500/10 transition">
                                        <iconify-icon icon="lucide:eye" class="text-lg"></iconify-icon>
                                    </button>


                                    {{-- Admin Approval Actions --}}
                                    <template x-if="canManage && row.status === 'pending'">
                                        <div class="flex items-center gap-1.5">

                                            <button type="button"
                                                @click="openAction(row, 'approved')"
                                                title="Approve"
                                                class="h-8 w-8 flex items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition">
                                                <iconify-icon icon="lucide:check-circle" class="text-lg"></iconify-icon>
                                            </button>

                                            <button type="button"
                                                @click="openAction(row, 'rejected')"
                                                title="Reject"
                                                class="h-8 w-8 flex items-center justify-center rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition">
                                                <iconify-icon icon="lucide:x-circle" class="text-lg"></iconify-icon>
                                            </button>

                                        </div>
                                    </template>


                                    {{-- Employee Cancellation --}}
                                    <template x-if="!canManage && row.status === 'pending'">
                                        <button type="button"
                                            @click="openAction(row, 'cancelled')"
                                            title="Cancel Application"
                                            class="h-8 w-8 flex items-center justify-center rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition">
                                            <iconify-icon icon="lucide:ban" class="text-lg"></iconify-icon>
                                        </button>
                                    </template>

                                </div>
                            </td>

                        </tr>
                    </template>

                </tbody>
            </table>
        </div>


        {{-- Footer --}}
          <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-5 py-3.5 border-t border-neutral-100 dark:border-white/[0.06] bg-neutral-50/40 dark:bg-white/[0.01]">
            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                Showing
                <span class="font-semibold text-neutral-800 dark:text-neutral-200" x-text="pagination.from"></span>
                to
                <span class="font-semibold text-neutral-800 dark:text-neutral-200" x-text="pagination.to"></span>
                of
                <span class="font-semibold text-neutral-800 dark:text-neutral-200" x-text="pagination.total"></span>
                results
            </div>

            <div class="flex items-center gap-1.5">
                <button type="button"
                    @click="fetchRows(pagination.current_page - 1)"
                    :disabled="pagination.current_page <= 1 || loading"
                    class="inline-flex items-center gap-1 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-1.5 text-xs font-medium text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-700 disabled:opacity-45 disabled:pointer-events-none transition">
                    <iconify-icon icon="lucide:chevron-left" class="text-sm"></iconify-icon>
                    <span>Prev</span>
                </button>

                <template x-for="page in pagination.last_page" :key="page">
                    <button type="button"
                        @click="fetchRows(page)"
                        :disabled="loading"
                        :class="page === pagination.current_page
                            ? 'bg-[#1968b2] text-white border-[#1968b2]'
                            : 'bg-white dark:bg-neutral-800 text-neutral-700 dark:text-neutral-200 border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-700'"
                        class="h-8 min-w-[2rem] rounded-lg border px-2.5 text-xs font-semibold transition"
                        x-text="page"></button>
                </template>

                <button type="button"
                    @click="fetchRows(pagination.current_page + 1)"
                    :disabled="pagination.current_page >= pagination.last_page || loading"
                    class="inline-flex items-center gap-1 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-1.5 text-xs font-medium text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-700 disabled:opacity-45 disabled:pointer-events-none transition">
                    <span>Next</span>
                    <iconify-icon icon="lucide:chevron-right" class="text-sm"></iconify-icon>
                </button>
            </div>
        </div>

    </div>


    {{-- View Application Modal --}}
    <div x-show="showViewModal" x-cloak class="fixed inset-0 z-[99999] overflow-y-auto">

        <div class="fixed inset-0 bg-neutral-950/50 backdrop-blur-sm"
            @click="showViewModal = false"></div>

        <div class="relative min-h-full flex items-center justify-center p-4">
            <div class="relative w-full max-w-xl rounded-2xl bg-white dark:bg-neutral-900 shadow-2xl border border-neutral-200 dark:border-neutral-800">

                <div class="flex items-center justify-between p-5 border-b border-neutral-100 dark:border-neutral-800">
                    <div>
                        <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Application Details</h3>
                        <p class="text-xs text-neutral-500 mt-1" x-text="selectedRow ? '#LV-' + selectedRow.id : ''"></p>
                    </div>

                    <button @click="showViewModal = false"
                        class="h-8 w-8 rounded-lg hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-500">
                        <iconify-icon icon="lucide:x" class="text-lg"></iconify-icon>
                    </button>
                </div>

                <template x-if="selectedRow">
                    <div class="p-5 space-y-5">

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-neutral-400">Employee</p>
                                <p class="mt-1 text-sm font-semibold text-neutral-900 dark:text-white" x-text="selectedRow.employee"></p>
                            </div>

                            <div>
                                <p class="text-xs text-neutral-400">Leave Type</p>
                                <p class="mt-1 text-sm font-semibold text-neutral-900 dark:text-white" x-text="selectedRow.leave_type"></p>
                            </div>

                            <div>
                                <p class="text-xs text-neutral-400">Start Date</p>
                                <p class="mt-1 text-sm font-medium text-neutral-800 dark:text-neutral-200" x-text="selectedRow.start_date"></p>
                            </div>

                            <div>
                                <p class="text-xs text-neutral-400">End Date</p>
                                <p class="mt-1 text-sm font-medium text-neutral-800 dark:text-neutral-200" x-text="selectedRow.end_date"></p>
                            </div>

                            <div>
                                <p class="text-xs text-neutral-400">Total Days</p>
                                <p class="mt-1 text-sm font-semibold text-neutral-900 dark:text-white" x-text="selectedRow.total_days + ' Days'"></p>
                            </div>

                            <div>
                                <p class="text-xs text-neutral-400">Applied On</p>
                                <p class="mt-1 text-sm font-medium text-neutral-800 dark:text-neutral-200" x-text="selectedRow.applied_at"></p>
                            </div>
                        </div>

                        <div class="border-t border-neutral-100 dark:border-neutral-800 pt-4">
                            <p class="text-xs text-neutral-400 mb-2">Reason for Leave</p>
                            <p class="text-sm text-neutral-700 dark:text-neutral-300 leading-6" x-text="selectedRow.reason"></p>
                        </div>

                        <div class="border-t border-neutral-100 dark:border-neutral-800 pt-4">
                            <p class="text-xs text-neutral-400 mb-2">Review Comments</p>
                            <p class="text-sm text-neutral-700 dark:text-neutral-300" x-text="selectedRow.review_comments || 'No review comments yet.'"></p>
                        </div>

                    </div>
                </template>

                <div class="flex justify-end p-5 border-t border-neutral-100 dark:border-neutral-800">
                    <button @click="showViewModal = false"
                        class="rounded-xl bg-neutral-100 dark:bg-neutral-800 px-5 py-2 text-sm font-semibold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-200 dark:hover:bg-neutral-700">
                        Close
                    </button>
                </div>

            </div>
        </div>
    </div>


    {{-- Approve / Reject / Cancel Confirmation Modal --}}
    <div x-show="showActionModal" x-cloak class="fixed inset-0 z-[99999] overflow-y-auto">

        <div class="fixed inset-0 bg-neutral-950/50 backdrop-blur-sm"
            @click="showActionModal = false"></div>

        <div class="relative min-h-full flex items-center justify-center p-4">

            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-2xl">

                <div class="p-6">

                    <div class="flex items-start gap-3">
                        <div :class="{
                            'bg-emerald-50 text-emerald-600': actionType === 'approved',
                            'bg-red-50 text-red-600': actionType === 'rejected',
                            'bg-amber-50 text-amber-600': actionType === 'cancelled'
                        }"
                            class="h-11 w-11 rounded-xl flex items-center justify-center shrink-0">
                            <iconify-icon :icon="actionType === 'approved' ? 'lucide:check-circle' : actionType === 'rejected' ? 'lucide:x-circle' : 'lucide:ban'"
                                class="text-xl"></iconify-icon>
                        </div>

                        <div>
                            <h3 class="text-base font-bold text-neutral-900 dark:text-white"
                                x-text="actionType === 'approved' ? 'Approve Application?' : actionType === 'rejected' ? 'Reject Application?' : 'Cancel Application?'"></h3>

                            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                                Are you sure you want to
                                <span class="font-semibold capitalize" x-text="actionType"></span>
                                this leave application?
                            </p>
                        </div>
                    </div>


                    <div class="mt-5" x-show="actionType === 'rejected' || actionType === 'cancelled'">
                        <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">
                            Comments / Reason
                        </label>

                        <textarea x-model="actionComments"
                            rows="3"
                            placeholder="Write your comments..."
                            class="w-full rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 px-3 py-2.5 text-sm text-neutral-800 dark:text-white outline-none focus:border-[#1968b2]"></textarea>
                    </div>


                    <div class="flex justify-end gap-2 mt-6">

                        <button type="button"
                            @click="showActionModal = false"
                            class="rounded-xl border border-neutral-200 dark:border-neutral-700 px-4 py-2 text-sm font-medium text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800">
                            Back
                        </button>

                        <button type="button"
                            @click="confirmAction()"
                            :class="{
                                'bg-emerald-600 hover:bg-emerald-700': actionType === 'approved',
                                'bg-red-600 hover:bg-red-700': actionType === 'rejected',
                                'bg-amber-600 hover:bg-amber-700': actionType === 'cancelled'
                            }"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-white transition">
                            Confirm
                        </button>

                    </div>

                </div>
            </div>
        </div>
    </div>

</div>


{{-- Alpine Component --}}
<script>
    function leaveManagement() {
        return {
            canManage: @json($canManageLeave ?? true),

            search: '',
            statusFilter: 'all',
            typeFilter: 'all',
            dateFilter: '',

            showViewModal: false,
            showActionModal: false,

            selectedRow: null,
            actionType: '',
            actionComments: '',

            applications: [
                {
                    id: 1,
                    employee: 'Shoriful Islam',
                    designation: 'Software Engineer',
                    leave_type: 'Casual Leave',
                    type: 'casual',
                    start_date: '2026-12-10',
                    end_date: '2026-12-12',
                    total_days: 3,
                    is_half_day: false,
                    half_day_type: null,
                    reason: 'Family function and personal work.',
                    applied_at: '06 Dec 2026',
                    status: 'pending',
                    review_comments: '',
                    typeColor: 'bg-blue-50 text-blue-600'
                },
                {
                    id: 2,
                    employee: 'Rahim Ahmed',
                    designation: 'Accountant',
                    leave_type: 'Sick Leave',
                    type: 'sick',
                    start_date: '2026-12-03',
                    end_date: '2026-12-04',
                    total_days: 2,
                    is_half_day: false,
                    half_day_type: null,
                    reason: 'Due to physical illness.',
                    applied_at: '02 Dec 2026',
                    status: 'approved',
                    review_comments: 'Approved.',
                    typeColor: 'bg-rose-50 text-rose-600'
                },
                {
                    id: 3,
                    employee: 'Nusrat Jahan',
                    designation: 'HR Executive',
                    leave_type: 'Annual Leave',
                    type: 'annual',
                    start_date: '2026-12-15',
                    end_date: '2026-12-19',
                    total_days: 5,
                    is_half_day: false,
                    half_day_type: null,
                    reason: 'Personal vacation.',
                    applied_at: '01 Dec 2026',
                    status: 'rejected',
                    review_comments: 'Insufficient leave balance.',
                    typeColor: 'bg-purple-50 text-purple-600'
                },
                {
                    id: 4,
                    employee: 'Karim Hasan',
                    designation: 'Marketing Executive',
                    leave_type: 'Casual Leave',
                    type: 'casual',
                    start_date: '2026-12-08',
                    end_date: '2026-12-08',
                    total_days: 0.5,
                    is_half_day: true,
                    half_day_type: 'first_half',
                    reason: 'Personal work.',
                    applied_at: '30 Nov 2026',
                    status: 'pending',
                    review_comments: '',
                    typeColor: 'bg-blue-50 text-blue-600'
                },
                {
                    id: 5,
                    employee: 'Sadia Akter',
                    designation: 'Admin Officer',
                    leave_type: 'Earned Leave',
                    type: 'earned',
                    start_date: '2026-11-25',
                    end_date: '2026-11-27',
                    total_days: 3,
                    is_half_day: false,
                    half_day_type: null,
                    reason: 'Personal vacation.',
                    applied_at: '20 Nov 2026',
                    status: 'cancelled',
                    review_comments: 'Cancelled by employee.',
                    typeColor: 'bg-amber-50 text-amber-600'
                }
            ],

            get filteredRows() {
                return this.applications.filter(row => {

                    const keyword = this.search.toLowerCase();

                    const matchesSearch =
                        row.employee.toLowerCase().includes(keyword) ||
                        row.leave_type.toLowerCase().includes(keyword) ||
                        row.reason.toLowerCase().includes(keyword) ||
                        String(row.id).includes(keyword);

                    const matchesStatus =
                        this.statusFilter === 'all' ||
                        row.status === this.statusFilter;

                    const matchesType =
                        this.typeFilter === 'all' ||
                        row.type === this.typeFilter;

                    const matchesDate =
                        !this.dateFilter ||
                        row.start_date === this.dateFilter ||
                        row.end_date === this.dateFilter;

                    return matchesSearch && matchesStatus && matchesType && matchesDate;
                });
            },

            get summaryCards() {
                return [
                    {
                        key: 'all',
                        label: 'Total Applications',
                        value: this.applications.length,
                        icon: 'lucide:files',
                        iconBg: 'bg-blue-50 text-blue-600'
                    },
                    {
                        key: 'pending',
                        label: 'Pending',
                        value: this.applications.filter(r => r.status === 'pending').length,
                        icon: 'lucide:clock',
                        iconBg: 'bg-amber-50 text-amber-600'
                    },
                    {
                        key: 'approved',
                        label: 'Approved',
                        value: this.applications.filter(r => r.status === 'approved').length,
                        icon: 'lucide:check-circle',
                        iconBg: 'bg-emerald-50 text-emerald-600'
                    },
                    {
                        key: 'rejected',
                        label: 'Rejected',
                        value: this.applications.filter(r => r.status === 'rejected').length,
                        icon: 'lucide:x-circle',
                        iconBg: 'bg-red-50 text-red-600'
                    },
                    {
                        key: 'cancelled',
                        label: 'Cancelled',
                        value: this.applications.filter(r => r.status === 'cancelled').length,
                        icon: 'lucide:ban',
                        iconBg: 'bg-neutral-100 text-neutral-600'
                    }
                ];
            },

            resetFilters() {
                this.search = '';
                this.statusFilter = 'all';
                this.typeFilter = 'all';
                this.dateFilter = '';
            },

            viewApplication(row) {
                this.selectedRow = row;
                this.showViewModal = true;
            },

            openAction(row, action) {
                this.selectedRow = row;
                this.actionType = action;
                this.actionComments = '';
                this.showActionModal = true;
            },

            confirmAction() {
                if (!this.selectedRow) return;

                // UI preview only.
                // Connect approve/reject/cancel API in the next step.
                this.selectedRow.status = this.actionType;
                this.selectedRow.review_comments = this.actionComments;

                this.showActionModal = false;
                this.selectedRow = null;
            }
        };
    }
</script>

    @endsection
