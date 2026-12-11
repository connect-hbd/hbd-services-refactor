@php
    $isEdit = $application !== null;
    $formAction = $isEdit
        ? role_route('role.leave-applications.update', ['leaveApplication' => $application->id])
        : role_route('role.leave-applications.store');
    $halfDayChecked = (bool) old('is_half_day', $application?->is_half_day ?? false);
@endphp

<div
    x-data="{
        halfDay: {{ $halfDayChecked ? 'true' : 'false' }},
        syncEndDate() {
            if (this.halfDay && this.$refs.start.value) {
                this.$refs.end.value = this.$refs.start.value;
            }
        }
    }"
    class="mx-auto max-w-5xl pb-12"
>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-800 dark:text-white">
                {{ $isEdit ? 'Edit Leave Application' : 'Apply for Leave' }}
            </h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                {{ $isEdit
                    ? 'Only pending applications can be edited.'
                    : 'Submit a leave request for approval.' }}
            </p>
        </div>

        <a href="{{ role_route('role.leave-applications.index') }}"
            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
            Back to Leave Applications
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            <p class="font-semibold">Please fix the following:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
        <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                @if ($canManage && ! $isEdit)
                    <div class="xl:col-span-2">
                        <label for="employee_id" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                            Employee <span class="text-red-500">*</span>
                        </label>
                        <select name="employee_id" id="employee_id" required
                            class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-4 text-sm text-neutral-800 focus:border-brand-500 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                            <option value="">Select employee</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((string) old('employee_id', $actingEmployee?->id) === (string) $employee->id)>
                                    {{ $employee->full_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('employee_id')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @elseif ($isEdit)
                    <div class="xl:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Employee</p>
                        <p class="mt-1 text-sm font-semibold text-neutral-900 dark:text-white">
                            {{ $application->employee?->full_name ?? '—' }}
                        </p>
                    </div>
                @endif

                <div>
                    <label for="leave_type_id" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Leave Type <span class="text-red-500">*</span>
                    </label>
                    <select name="leave_type_id" id="leave_type_id" required
                        class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-4 text-sm text-neutral-800 focus:border-brand-500 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                        <option value="">Select leave type</option>
                        @foreach ($leaveTypes as $leaveType)
                            <option value="{{ $leaveType->id }}" @selected((string) old('leave_type_id', $application?->leave_type_id) === (string) $leaveType->id)>
                                {{ $leaveType->name }} ({{ $leaveType->max_days_per_year }} days/year{{ $leaveType->is_paid ? '' : ', unpaid' }})
                            </option>
                        @endforeach
                    </select>
                    @error('leave_type_id')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Half Day
                    </label>
                    <label class="inline-flex h-11 items-center gap-3 rounded-lg border border-neutral-300 px-4 dark:border-neutral-700">
                        <input type="hidden" name="is_half_day" value="0">
                        <input type="checkbox" name="is_half_day" value="1" x-model="halfDay" @change="syncEndDate()"
                            class="h-4 w-4 rounded border-neutral-300 text-brand-600 focus:ring-brand-500">
                        <span class="text-sm text-neutral-700 dark:text-neutral-300">This is a half-day leave</span>
                    </label>
                </div>

                <div>
                    <label for="start_date" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Start Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="start_date" id="start_date" x-ref="start"
                        min="{{ now()->toDateString() }}"
                        @change="syncEndDate()"
                        value="{{ old('start_date', $application?->start_date?->format('Y-m-d')) }}"
                        required
                        class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-4 text-sm text-neutral-800 focus:border-brand-500 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    @error('start_date')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="end_date" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        End Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="end_date" id="end_date" x-ref="end"
                        min="{{ now()->toDateString() }}"
                        :readonly="halfDay"
                        value="{{ old('end_date', $application?->end_date?->format('Y-m-d')) }}"
                        required
                        class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-4 text-sm text-neutral-800 focus:border-brand-500 focus:outline-none focus:ring-3 focus:ring-brand-500/10 disabled:bg-neutral-100 disabled:text-neutral-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                    <p x-show="halfDay" x-cloak class="mt-1 text-xs text-amber-600">
                        Half-day leave applies to the start date only.
                    </p>
                    @error('end_date')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-show="halfDay" x-cloak>
                    <label for="half_day_type" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Half Day Session <span class="text-red-500">*</span>
                    </label>
                    <select name="half_day_type" id="half_day_type"
                        class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-4 text-sm text-neutral-800 focus:border-brand-500 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">
                        <option value="">Select session</option>
                        <option value="first_half" @selected(old('half_day_type', $application?->half_day_type) === 'first_half')>First Half</option>
                        <option value="second_half" @selected(old('half_day_type', $application?->half_day_type) === 'second_half')>Second Half</option>
                    </select>
                    @error('half_day_type')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="xl:col-span-2">
                    <label for="reason" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Reason <span class="text-red-500">*</span>
                    </label>
                    <textarea name="reason" id="reason" rows="4" required minlength="10" maxlength="2000"
                        placeholder="Briefly describe the reason for this leave..."
                        class="w-full rounded-lg border border-neutral-300 bg-white px-4 py-3 text-sm text-neutral-800 focus:border-brand-500 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white">{{ old('reason', $application?->reason) }}</textarea>
                    @error('reason')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="xl:col-span-2">
                    <label for="attachment" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Supporting Document
                    </label>
                    <input type="file" name="attachment" id="attachment"
                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                        class="block w-full cursor-pointer rounded-lg border border-neutral-300 bg-white px-3 py-2.5 text-sm text-neutral-700 file:mr-4 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300">
                    <p class="mt-1 text-xs text-neutral-500">PDF, JPG, PNG, DOC or DOCX. Max 5 MB.</p>
                    @if ($application?->attachment)
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk(config('leave.attachment_disk', 'public'))->url($application->attachment) }}"
                            target="_blank"
                            class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:underline">
                            View current attachment
                        </a>
                    @endif
                    @error('attachment')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($balances->isNotEmpty())
                <div class="rounded-xl border border-neutral-200 bg-neutral-50/60 p-4 dark:border-neutral-800 dark:bg-white/[0.02]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Leave Balance ({{ now()->year }})</p>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($balances as $balance)
                            <div class="rounded-lg border border-neutral-200 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                                <p class="truncate text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                                    {{ $balance->leaveType?->name }}
                                </p>
                                <p class="mt-1 text-lg font-bold text-neutral-900 dark:text-white">
                                    {{ number_format($balance->available, 1) }}
                                    <span class="text-xs font-medium text-neutral-400">days left</span>
                                </p>
                                <p class="text-[11px] text-neutral-500">
                                    Allocated {{ number_format((float) $balance->total_allocated, 1) }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-end gap-3 border-t border-neutral-200 pt-4 dark:border-neutral-800">
                <a href="{{ role_route('role.leave-applications.index') }}"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-neutral-300 px-5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                    Cancel
                </a>
                <button type="submit"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-600 px-6 text-sm font-semibold text-white hover:bg-brand-700">
                    {{ $isEdit ? 'Update Application' : 'Submit Application' }}
                </button>
            </div>
        </form>
    </div>
</div>
