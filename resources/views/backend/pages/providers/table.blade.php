@php
    $isPaginator = $items instanceof \Illuminate\Pagination\AbstractPaginator;
    $collection = $isPaginator ? $items->getCollection() : collect($items);

    $tableRowData = $collection
        ->map(function ($item) {
            return [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'short_name' => $item->short_name,
                'phone' => $item->phone,
                'state' => $item->state,
                'universities' => $item->campuses
                    ->pluck('university.name')
                    ->filter()
                    ->unique()
                    ->implode(', '),
                'campuses' => $item->campuses->pluck('name')->filter()->implode(', '),
                'user_name' => $item->user?->name,
                'email' => $item->user?->email,
                'user_phone' => $item->user?->phone,
                'status' => $item->user?->status ?? 'inactive',
                'created_at' => $item->created_at?->format('d M Y'),
            ];
        })
        ->values();

    $paginationMeta = $isPaginator
        ? [
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
            'per_page' => $items->perPage(),
            'total' => $items->total(),
            'from' => $items->firstItem() ?? 0,
            'to' => $items->lastItem() ?? 0,
            'prev_page_url' => $items->previousPageUrl(),
            'next_page_url' => $items->nextPageUrl(),
        ]
        : [
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => max($tableRowData->count(), 1),
            'total' => $tableRowData->count(),
            'from' => $tableRowData->count() > 0 ? 1 : 0,
            'to' => $tableRowData->count(),
            'prev_page_url' => null,
            'next_page_url' => null,
        ];

    $role = request()->route('role');
    $search = request('search', '');
@endphp

<div x-data="{
    search: {{ \Illuminate\Support\Js::from($search) }},
    tableRowData: {{ \Illuminate\Support\Js::from($tableRowData) }},
    pagination: {{ \Illuminate\Support\Js::from($paginationMeta) }},
    baseUrl: {{ \Illuminate\Support\Js::from(url('/' . $role . '/providers')) }},
    endpointUrl: {{ \Illuminate\Support\Js::from(url()->current()) }},

    loading: false,
    showDeleteModal: false,
    rowToDelete: null,

    init() {
        this.$watch('search', () => {
            this.fetchRows(1);
        });
    },

    async fetchRows(page = 1) {
        this.loading = true;

        try {
            const url = new URL(this.endpointUrl, window.location.origin);
            if (this.search.trim() !== '') {
                url.searchParams.set('search', this.search.trim());
            } else {
                url.searchParams.delete('search');
            }
            if (page > 1) {
                url.searchParams.set('page', page);
            } else {
                url.searchParams.delete('page');
            }

            window.history.replaceState({}, '', url.toString());

            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) return;

            const data = await response.json();
            this.tableRowData = Array.isArray(data.rows) ? data.rows : [];
            if (data.pagination) {
                this.pagination = data.pagination;
            }
        } finally {
            this.loading = false;
        }
    },

    clearSearch() {
        this.search = '';
    },

    openDeleteModal(row) {
        this.rowToDelete = row;
        this.showDeleteModal = true;
    },

    closeDeleteModal() {
        this.showDeleteModal = false;
        this.rowToDelete = null;
    },

    confirmDelete() {
        if (!this.rowToDelete) return;
        this.$refs.deleteForm.submit();
    }
}" @keydown.escape.window="closeDeleteModal()">

    {{-- Delete Form --}}
    <form x-ref="deleteForm" :action="rowToDelete ? (baseUrl + '/' + rowToDelete.id) : '#'" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    {{-- Delete Modal --}}
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-[99999]">
        <div class="absolute inset-0 bg-neutral-900/50 backdrop-blur-[1px]" @click="closeDeleteModal()"></div>

        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-xl">
                <div class="p-6">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400">
                            <iconify-icon icon="lucide:trash-2" class="text-xl"></iconify-icon>
                        </div>
                        <div>
                            <div class="text-base font-semibold text-neutral-900 dark:text-white">
                                Delete Provider?
                            </div>
                            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
                                This will permanently remove
                                <span class="font-semibold text-neutral-900 dark:text-white"
                                    x-text="rowToDelete ? (rowToDelete.user_name || rowToDelete.short_name || ('#' + rowToDelete.id)) : ''"></span>.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2.5">
                        <button type="button" @click="closeDeleteModal()"
                            class="inline-flex items-center justify-center rounded-lg border border-neutral-300 dark:border-neutral-700 px-4 py-2 text-sm font-medium text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition">
                            Cancel
                        </button>

                        <button type="button" @click="confirmDelete()"
                            class="inline-flex items-center gap-1.5 justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 transition">
                            <iconify-icon icon="lucide:trash-2" class="text-base"></iconify-icon>
                            <span>Delete</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="overflow-hidden rounded-2xl border border-neutral-200/80 dark:border-white/[0.06] bg-white dark:bg-neutral-900 shadow-sm">

        {{-- Live Search Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 sm:px-6 sm:py-4 border-b border-neutral-100 dark:border-white/[0.06]">
            <div class="relative w-full sm:max-w-md">
                <iconify-icon icon="lucide:search"
                    class="pointer-events-none absolute inset-y-3 left-3.5 my-auto text-base text-neutral-400"></iconify-icon>

                <input type="text"
                    x-model.debounce.350ms="search"
                    @keydown.enter.prevent="fetchRows(1)"
                    placeholder="Live search by name, phone, or email..."
                    class="h-10 w-full rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50/70 dark:bg-neutral-800/70 pl-10 pr-9 text-sm text-neutral-800 dark:text-white placeholder-neutral-400 outline-none transition focus:border-[#1968b2] focus:bg-white dark:focus:bg-neutral-800 focus:ring-2 focus:ring-[#1968b2]/15">

                <button type="button" x-show="search.length > 0" x-cloak @click="clearSearch()"
                    title="Clear search"
                    class="absolute inset-y-0 right-2.5 flex items-center text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 transition">
                    <iconify-icon icon="lucide:x" class="text-base"></iconify-icon>
                </button>
            </div>

            <div class="flex items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400">
                <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5 text-[#1968b2] font-medium">
                    <iconify-icon icon="lucide:loader-2" class="text-sm animate-spin"></iconify-icon>
                    <span>Searching...</span>
                </span>
                <span x-show="!loading" x-text="'Total: ' + pagination.total"></span>
            </div>
        </div>

        {{-- Table --}}
        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-neutral-50/80 dark:bg-white/[0.02] border-b border-neutral-100 dark:border-white/[0.06]">
                    <tr>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider">ID</th>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider">Name</th>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider">Contact</th>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider">University</th>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider">Campus</th>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider">Contract Date</th>
                        <th class="px-5 py-3.5 text-xs font-semibold text-neutral-500 uppercase tracking-wider text-right">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-neutral-100 dark:divide-white/[0.05]">
                    <template x-if="tableRowData.length === 0">
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <div class="inline-flex flex-col items-center gap-2 text-neutral-500 dark:text-neutral-400">
                                    <iconify-icon icon="lucide:inbox" class="text-2xl text-neutral-400"></iconify-icon>
                                    <span class="text-sm">No matching providers found.</span>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <template x-for="row in tableRowData" :key="row.id">
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-white/[0.015] transition-colors">
                            {{-- ID --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2 py-1 bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400 rounded-md text-xs font-mono"
                                    x-text="'#' + row.id"></span>
                            </td>

                            {{-- Name --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-[#1968b2]/10 text-[#1968b2] font-semibold text-sm shrink-0"
                                        x-text="
                                            row.user_name
                                                ? row.user_name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
                                                : '?'
                                        ">
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-neutral-900 dark:text-white"
                                            x-text="row.user_name || row.short_name || 'N/A'"></div>
                                        <div class="text-xs text-neutral-500 dark:text-neutral-400"
                                            x-text="row.short_name || ''"></div>
                                    </div>
                                </div>
                            </td>

                            {{-- Contact --}}
                            <td class="px-5 py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 text-sm text-neutral-700 dark:text-neutral-300">
                                        <iconify-icon icon="lucide:mail" class="text-xs text-neutral-400 shrink-0"></iconify-icon>
                                        <span x-text="row.email || 'No email'"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                                        <iconify-icon icon="lucide:phone" class="text-xs text-neutral-400 shrink-0"></iconify-icon>
                                        <span x-text="row.phone || row.user_phone || 'No phone'"></span>
                                    </div>
                                </div>
                            </td>

                            {{-- Universities --}}
                            <td class="px-5 py-4">
                                <div class="max-w-[220px] text-sm text-neutral-700 dark:text-neutral-300"
                                    x-text="row.universities || 'None assigned'"></div>
                            </td>

                            {{-- Campuses --}}
                            <td class="px-5 py-4">
                                <div class="max-w-[200px] text-sm text-neutral-600 dark:text-neutral-400 truncate"
                                    :title="row.campuses" x-text="row.campuses || 'None assigned'"></div>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                <span
                                    :class="row.status === 'active'
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
                                        : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium capitalize">
                                    <iconify-icon :icon="row.status === 'active' ? 'lucide:check-circle-2' : 'lucide:x-circle'"
                                        class="text-xs"></iconify-icon>
                                    <span x-text="row.status"></span>
                                </span>
                            </td>

                            {{-- Contract Date --}}
                            <td class="px-5 py-4">
                                <span class="text-sm text-neutral-500 dark:text-neutral-400 whitespace-nowrap"
                                    x-text="row.created_at || 'N/A'"></span>
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex justify-end gap-1.5">
                                    <a :href="baseUrl + '/' + row.id + '/edit'"
                                        class="inline-flex items-center justify-center p-2 text-neutral-500 hover:text-[#1968b2] hover:bg-[#1968b2]/10 rounded-lg transition"
                                        title="Edit">
                                        <iconify-icon icon="lucide:square-pen" class="text-lg"></iconify-icon>
                                    </a>

                                    <button type="button" @click="openDeleteModal(row)"
                                        class="inline-flex items-center justify-center p-2 text-neutral-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition"
                                        title="Delete">
                                        <iconify-icon icon="lucide:trash-2" class="text-lg"></iconify-icon>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pagination Bar --}}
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

</div>