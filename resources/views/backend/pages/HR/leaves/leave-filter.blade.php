
     {{-- Date Filter --}}
    @include('backend.pages.HR.leaves.date-range-filter', [
        'startValue' => $filters['start_date'] ?? '',
        'endValue' => $filters['end_date'] ?? '',
    ])
    {{-- Status Filter --}}
    <div class="relative min-w-50 flex-1 sm:flex-initial">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400 dark:text-neutral-500">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <select x-model="statusFilter" @change="fetchRows(1)" aria-label="Filter by Status"
            class="h-10 w-full placeholder:text-neutral-400 appearance-none rounded-xl border border-neutral-200/90 bg-white pl-9 pr-9 text-[13px] font-medium text-neutral-700 shadow-xs transition-all duration-150 hover:border-neutral-300 focus:border-[#1968b2] focus:outline-none focus:ring-4 focus:ring-[#1968b2]/15 dark:border-neutral-700/80 dark:bg-neutral-800/90 dark:text-neutral-200 dark:hover:border-neutral-600 dark:focus:border-[#1968b2]">
            <option value="all">All Status</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="cancelled">Cancelled</option>
        </select>
      
    </div>

    {{-- Leave Type Filter --}}
    <div class="relative min-w-50 flex-1 sm:flex-initial">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400 dark:text-neutral-500">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
            </svg>
        </div>
        <select x-model="typeFilter" @change="fetchRows(1)" aria-label="Filter by Leave Type"
            class="h-10 w-full placeholder:text-neutral-400 appearance-none rounded-xl border border-neutral-200/90 bg-white pl-9 pr-9 text-[13px] font-medium text-neutral-700 shadow-xs transition-all duration-150 hover:border-neutral-300 focus:border-[#1968b2] focus:outline-none focus:ring-4 focus:ring-[#1968b2]/15 dark:border-neutral-700/80 dark:bg-neutral-800/90 dark:text-neutral-200 dark:hover:border-neutral-600 dark:focus:border-[#1968b2]">
            <option value="all">All Leave Types</option>
            @foreach (($leaveTypes ?? collect()) as $leaveType)
                <option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>
            @endforeach
        </select>
       
    </div>
