@extends('backend.layouts.app')

@section('content')
    @php
        $application = $leaveApplication;
        $statusClasses = [
            'pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
            'approved' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
            'rejected' => 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400',
            'cancelled' => 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300',
        ];
        $days = rtrim(rtrim(number_format((float) $application->total_days, 2), '0'), '.');
    @endphp

    <div class="mx-auto max-w-4xl space-y-6 pb-12">
        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-neutral-800 dark:text-white">
                    Leave Application #LV-{{ str_pad((string) $application->id, 4, '0', STR_PAD_LEFT) }}
                </h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Submitted {{ $application->applied_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <a href="{{ role_route('role.leave-applications.index') }}"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                Back
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between border-b border-neutral-100 p-5 dark:border-neutral-800">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Employee</p>
                    <p class="mt-1 text-base font-bold text-neutral-900 dark:text-white">
                        {{ $application->employee?->full_name ?? '—' }}
                    </p>
                    <p class="text-xs text-neutral-500">
                        {{ $application->employee?->currentEmployment?->designation?->name ?? '—' }}
                        @if ($application->employee?->user?->email)
                            &middot; {{ $application->employee->user->email }}
                        @endif
                    </p>
                </div>

                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $statusClasses[$application->status] ?? '' }}">
                    {{ $application->status }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Leave Type</p>
                    <p class="mt-1 text-sm font-medium text-neutral-800 dark:text-neutral-200">
                        {{ $application->leaveType?->name ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Total Days</p>
                    <p class="mt-1 text-sm font-medium text-neutral-800 dark:text-neutral-200">
                        {{ $days }} day(s)
                        @if ($application->is_half_day)
                            <span class="text-amber-600">
                                &middot; {{ ucwords(str_replace('_', ' ', (string) $application->half_day_type)) }}
                            </span>
                        @endif
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Start Date</p>
                    <p class="mt-1 text-sm font-medium text-neutral-800 dark:text-neutral-200">
                        {{ $application->start_date->format('d M Y') }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">End Date</p>
                    <p class="mt-1 text-sm font-medium text-neutral-800 dark:text-neutral-200">
                        {{ $application->end_date->format('d M Y') }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Reason</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-neutral-700 dark:text-neutral-300">
                        {{ $application->reason }}
                    </p>
                </div>

                @if ($application->attachment)
                    <div class="sm:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Attachment</p>
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk(config('leave.attachment_disk', 'public'))->url($application->attachment) }}"
                            target="_blank"
                            class="mt-1 inline-flex text-sm font-semibold text-brand-600 hover:underline">
                            View supporting document
                        </a>
                    </div>
                @endif
            </div>

            @if ($application->reviewed_at || $application->review_comments)
                <div class="border-t border-neutral-100 bg-neutral-50/60 p-5 dark:border-neutral-800 dark:bg-white/[0.02]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Review</p>
                    <p class="mt-1 text-sm text-neutral-700 dark:text-neutral-300">
                        {{ $application->review_comments ?: 'No review comments.' }}
                    </p>
                    <p class="mt-2 text-xs text-neutral-500">
                        Reviewed by {{ $application->reviewer?->name ?? 'System' }}
                        @if ($application->reviewed_at)
                            on {{ $application->reviewed_at->format('d M Y, h:i A') }}
                        @endif
                    </p>
                </div>
            @endif
        </div>

        {{-- Actions --}}
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex flex-wrap items-center gap-2">
                @if ($application->isPending() && (($isOwner && auth()->user()->can('leave-application.create')) || $canManage))
                    <a href="{{ role_route('role.leave-applications.edit', ['leaveApplication' => $application->id]) }}"
                        class="inline-flex h-10 items-center rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                        Edit Application
                    </a>
                @endif

                @if ($application->isPending() && $isOwner && auth()->user()->can('leave-application.cancel'))
                    <form action="{{ role_route('role.leave-applications.cancel', ['leaveApplication' => $application->id]) }}"
                        method="POST" onsubmit="return confirm('Cancel this leave application?')">
                        @csrf
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg bg-amber-600 px-4 text-sm font-semibold text-white hover:bg-amber-700">
                            Cancel Application
                        </button>
                    </form>
                @endif

                @if ($application->isPending() && (($isOwner && auth()->user()->can('leave-application.delete')) || $canManage))
                    <form action="{{ role_route('role.leave-applications.destroy', ['leaveApplication' => $application->id]) }}"
                        method="POST" onsubmit="return confirm('Delete this leave application permanently?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg border border-red-300 px-4 text-sm font-semibold text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:hover:bg-red-500/10">
                            Delete
                        </button>
                    </form>
                @endif

                @if ($application->isApproved() && $canRevert && ($canApprove || $canReject))
                    <form action="{{ role_route('role.leave-applications.revert', ['leaveApplication' => $application->id]) }}"
                        method="POST" onsubmit="return confirm('Revert this approved leave back to pending?')">
                        @csrf
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg bg-neutral-800 px-4 text-sm font-semibold text-white hover:bg-neutral-900">
                            Revert to Pending
                        </button>
                    </form>
                @endif
            </div>

            @if (($canApprove || $canReject) && $application->isPending())
                <form action="{{ role_route('role.leave-applications.approve', ['leaveApplication' => $application->id]) }}"
                    method="POST" class="mt-5 border-t border-neutral-100 pt-5 dark:border-neutral-800">
                    @csrf

                    <label for="review_comments"
                        class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Review Comment
                    </label>
                    <textarea name="review_comments" id="review_comments" rows="3"
                        placeholder="Write an optional approval note or a required rejection reason..."
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"></textarea>
                    @error('review_comments')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-3 flex justify-end gap-2">
                        @if ($canReject)
                            <button type="submit"
                                formaction="{{ role_route('role.leave-applications.reject', ['leaveApplication' => $application->id]) }}"
                                class="inline-flex h-10 items-center rounded-lg bg-red-600 px-5 text-sm font-semibold text-white hover:bg-red-700">
                                Reject
                            </button>
                        @endif
                        @if ($canApprove)
                            <button type="submit"
                                class="inline-flex h-10 items-center rounded-lg bg-emerald-600 px-5 text-sm font-semibold text-white hover:bg-emerald-700">
                                Approve
                            </button>
                        @endif
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
