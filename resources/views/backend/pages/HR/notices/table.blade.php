
@php
    $collection = $items instanceof \Illuminate\Pagination\AbstractPaginator
        ? $items->getCollection()
        : collect($items);

    $tableRowData = $collection->map(function ($notice) {
        return [
            'id' => $notice->id,
            'title' => $notice->title,
            'description' => $notice->description ?? '—',
            'publish_date' => $notice->publish_date?->format('d M Y') ?? 'Immediately',
            'expiry_date' => $notice->expiry_date?->format('d M Y') ?? 'No expiry',
            'is_pinned' => (bool) $notice->is_pinned,
            'status' => $notice->is_active ? 'active' : 'inactive',
            'attachment' => $notice->attachment,
        ];
    })->values();

    $role = request()->route('role');
@endphp

<div x-data="{
    tableRowData: {{ \Illuminate\Support\Js::from($tableRowData) }},
    noticeBaseUrl: {{ \Illuminate\Support\Js::from(url('/' . $role . '/notices')) }},
    csrfToken: {{ \Illuminate\Support\Js::from(csrf_token()) }},

    async toggleStatus(row) {
        if (row.toggling) return;

        row.toggling = true;

        try {
            const response = await fetch(
                `${this.noticeBaseUrl}/${row.id}/toggle`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Failed to update notice status.');
            }

            row.status = data.is_active ? 'active' : 'inactive';

        } catch (error) {
            alert(error instanceof Error ? error.message : 'Something went wrong.');
        } finally {
            row.toggling = false;
        }
    },

    showDeleteModal: false,
    rowToDelete: null,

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
    <form x-ref="deleteForm"
        :action="rowToDelete ? (noticeBaseUrl + '/' + rowToDelete.id) : '#'"
        method="POST"
        class="hidden">
        @csrf
        @method('DELETE')
    </form>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDeleteModal" x-cloak
        class="fixed inset-0 z-[99999]"
        role="dialog"
        aria-modal="true"
        aria-labelledby="deleteNoticeTitle">

        <div class="absolute inset-0 bg-neutral-900/50"
            @click="closeDeleteModal()"></div>

        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-xl border border-neutral-200 bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900">

                <div class="p-5">
                    <div id="deleteNoticeTitle"
                        class="text-base font-semibold text-neutral-800 dark:text-white/90">
                        Delete Notice?
                    </div>

                    <div class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">
                        Are you sure you want to delete this notice?

                        <span class="font-semibold text-neutral-800 dark:text-white"
                            x-text="rowToDelete ? rowToDelete.title : ''"></span>

                        <p class="mt-2 text-xs text-red-500">
                            This action cannot be undone.
                        </p>
                    </div>

                    <div class="mt-5 flex justify-end gap-3">
                        <button type="button"
                            @click="closeDeleteModal()"
                            class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">
                            Cancel
                        </button>

                        <button type="button"
                            @click="confirmDelete()"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                            Delete Notice
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Notice Table --}}
    <div class="overflow-hidden rounded-xl border border-neutral-100 bg-white dark:border-white/5 dark:bg-neutral-900">

        <div class="max-w-full overflow-x-auto">
            <table class="w-full border-collapse text-left">

                <thead class="border-b border-neutral-100 bg-neutral-50 dark:border-white/5 dark:bg-white/2">
                    <tr>
                        <th class="px-5 py-4 text-xs font-medium uppercase tracking-wider text-neutral-500">
                            ID
                        </th>

                        <th class="px-5 py-4 text-xs font-medium uppercase tracking-wider text-neutral-500">
                            Notice
                        </th>

                        <th class="px-5 py-4 text-xs font-medium uppercase tracking-wider text-neutral-500">
                            Publish Date
                        </th>

                        <th class="px-5 py-4 text-xs font-medium uppercase tracking-wider text-neutral-500">
                            Expiry Date
                        </th>

                        <th class="px-5 py-4 text-xs font-medium uppercase tracking-wider text-neutral-500">
                            Type
                        </th>

                        @can('notice.manage')
                            <th class="px-5 py-4 text-right text-xs font-medium uppercase tracking-wider text-neutral-500">
                                Actions
                            </th>
                        @endcan
                    </tr>
                </thead>

                <tbody class="divide-y divide-neutral-100 dark:divide-white/5">

                    {{-- Empty State --}}
                    <template x-if="tableRowData.length === 0">
                        <tr>
                            <td colspan="6"
                                class="px-5 py-10 text-center text-sm text-neutral-500 dark:text-neutral-400">
                                No notice records found.
                            </td>
                        </tr>
                    </template>

                    {{-- Notice Rows --}}
                    <template x-for="(row, index) in tableRowData" :key="row.id">
                        <tr class="transition-colors hover:bg-neutral-50/50 dark:hover:bg-white/1">

                            {{-- ID --}}
                            <td class="px-5 py-4">
                                <span class="rounded bg-neutral-100 px-2 py-1 font-mono text-xs text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400"
                                    x-text="row.id"></span>
                            </td>

                            {{-- Notice Title & Description --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">

                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-sm font-bold uppercase text-brand-600 dark:bg-brand-500/10 dark:text-brand-400"
                                        x-text="row.title ? row.title.charAt(0) : 'N'"></div>

                                    <div>
                                        <span class="block text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                            x-text="row.title"></span>

                                        <span class="block max-w-xs truncate text-xs text-neutral-500 dark:text-neutral-400"
                                            x-text="row.description"></span>

                                        <template x-if="row.attachment">
                                            <span class="mt-1 inline-flex items-center gap-1 text-xs text-blue-600 dark:text-blue-400">
                                                <span>📎 Attachment available</span>
                                            </span>
                                        </template>
                                    </div>
                                </div>
                            </td>

                            {{-- Publish Date --}}
                            <td class="px-5 py-4 text-sm text-neutral-500 dark:text-neutral-400">
                                <span x-text="row.publish_date"></span>
                            </td>

                            {{-- Expiry Date --}}
                            <td class="px-5 py-4 text-sm text-neutral-500 dark:text-neutral-400">
                                <span x-text="row.expiry_date"></span>
                            </td>

                            {{-- Notice Type --}}
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1">

                                    <template x-if="row.is_pinned">
                                        <span class="rounded bg-amber-50 px-2 py-1 text-[10px] font-medium text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                            Pinned
                                        </span>
                                    </template>

                                    <template x-if="!row.is_pinned">
                                        <span class="rounded bg-neutral-100 px-2 py-1 text-[10px] font-medium text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400">
                                            General
                                        </span>
                                    </template>

                                    <span
                                        :class="row.status === 'active'
                                            ? 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400'
                                            : 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400'"
                                        class="rounded px-2 py-1 text-[10px] font-medium capitalize"
                                        x-text="row.status">
                                    </span>

                                </div>
                            </td>

                            {{-- Actions --}}
                            @can('notice.manage')
                                <td class="px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">

                                        {{-- Edit --}}
                                        <a :href="noticeBaseUrl + '/' + row.id + '/edit'"
                                            class="rounded-lg p-2 text-neutral-500 transition-all hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-blue-500/10">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>

                                        {{-- Delete --}}
                                        <button type="button"
                                            @click="openDeleteModal(row)"
                                            class="rounded-lg p-2 text-neutral-500 transition-all hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>

                                    </div>
                                </td>
                            @endcan

                        </tr>
                    </template>

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($items instanceof \Illuminate\Pagination\AbstractPaginator)
            <div class="border-t border-neutral-100 px-5 py-4 dark:border-white/5">
                {{ $items->links() }}
            </div>
        @endif

    </div>
</div>
