@extends('backend.layouts.app')

@php
    $role = request()->route('role');
@endphp

@section('content')
    <div x-data="{
        showSuccess: true,
        showDeleteModal: false,
        editingScope: null,
        selectedScope: null,

        openEditScope(scope) {
            this.editingScope = scope;

            window.dispatchEvent(
                new CustomEvent('university-scope:edit', {
                    detail: scope
                })
            );

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        },

        cancelEditScope() {
            this.editingScope = null;

            window.dispatchEvent(
                new CustomEvent('university-scope:reset')
            );
        },

        openDeleteModal(scope) {
            this.selectedScope = scope;
            this.showDeleteModal = true;
        },

        closeDeleteModal() {
            this.showDeleteModal = false;
            this.selectedScope = null;
        },
    }" @keydown.escape.window="closeDeleteModal()">

        {{-- Success Alert --}}
        @if (session('success'))
            <div x-show="showSuccess" x-transition x-init="setTimeout(() => showSuccess = false, 4000)"
                class="fixed right-5 top-5 z-[99999] w-full max-w-sm">
                <div class="relative">
                    <button type="button" @click="showSuccess = false"
                        class="absolute right-3 top-3 z-10 text-neutral-400 transition hover:text-neutral-600">
                        <iconify-icon icon="lucide:x" class="text-sm"></iconify-icon>
                    </button>

                    <x-ui.alert variant="success" title="" message="{{ session('success') }}" />
                </div>
            </div>
        @endif

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

            {{-- Form Card --}}
            <div x-ref="scopeForm"
                class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6 dark:border-neutral-800 dark:bg-neutral-900">

                <div class="mb-5 flex items-center justify-between border-b border-neutral-100 pb-4 dark:border-neutral-800">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-900 dark:text-white"
                            x-text="editingScope ? 'Edit University & Campus Scope' : 'Assign Universities & Campuses'"></h3>
                        <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                            Select a university and one or more campuses, click Add to queue them below, then save.
                        </p>
                    </div>

                    <span x-show="editingScope" x-cloak
                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        <iconify-icon icon="lucide:pencil" class="text-xs"></iconify-icon>
                        Editing Mode
                    </span>
                </div>

                <form method="POST"
                    :action="editingScope
                        ? '{{ url()->current() }}/scopes/' + editingScope.id
                        : '{{ url()->current() }}/scopes'">
                    @csrf

                    <template x-if="editingScope">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    @include('backend.pages.providers.scope-form')

                    <div class="mt-6 flex justify-end gap-2 border-t border-neutral-100 pt-5 dark:border-neutral-800">
                        <button type="button" x-show="editingScope" x-cloak @click="cancelEditScope()"
                            class="inline-flex items-center gap-2 rounded-lg border border-neutral-200 px-4 py-2.5 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                            <iconify-icon icon="lucide:x" class="text-sm"></iconify-icon>
                            <span>Cancel</span>
                        </button>

                        <button type="submit"
                            class="inline-flex min-w-40 items-center justify-center gap-2 rounded-lg bg-[#1968b2] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#155b9d]">
                            <iconify-icon icon="lucide:save" class="text-sm"></iconify-icon>
                            <span x-text="editingScope ? 'Update Scope' : 'Save Scope'"></span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Scope Table --}}
            <div class="mt-6 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">

                {{-- Table Header --}}
                <div class="flex flex-col gap-3 border-b border-neutral-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-neutral-800">
                    <div>
                        <h2 class="text-sm font-semibold text-neutral-900 dark:text-white">
                            University Scope
                        </h2>
                        <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                            University and campus access permissions configured for this provider.
                        </p>
                    </div>
                </div>

                {{-- Table Body --}}
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50/70 dark:border-neutral-800 dark:bg-neutral-800/30">
                                <th class="px-5 py-3 text-[10px] font-semibold uppercase tracking-wider text-neutral-500">
                                    University
                                </th>
                                <th class="px-5 py-3 text-[10px] font-semibold uppercase tracking-wider text-neutral-500">
                                    Campuses
                                </th>
                                <th class="px-5 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-neutral-500">
                                    Actions
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse($assignedCampuses as $scopeGroup)
                                @php
                                    $firstScope = $scopeGroup->first();

                                    $scopeData = [
                                        'id' => $firstScope->id,
                                        'university_id' => $firstScope->university_id,
                                        'university' => optional($firstScope->university)->name ?? '—',
                                        'campus' => $scopeGroup->pluck('campus.name')->filter()->implode(', '),
                                        'campus_ids' => $scopeGroup->pluck('campus_id')->filter()->values()->all(),
                                        'campuses' => $scopeGroup
                                            ->map(function ($scope) {
                                                return [
                                                    'id' => $scope->campus_id,
                                                    'name' => optional($scope->campus)->name,
                                                ];
                                            })
                                            ->filter(fn($c) => filled($c['id']) && filled($c['name']))
                                            ->values()
                                            ->all(),
                                    ];
                                @endphp

                                <tr class="transition-colors hover:bg-neutral-50/60 dark:hover:bg-white/[0.02]">
                                    {{-- University --}}
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#182F5A]/10 text-[#182F5A] dark:bg-blue-500/10 dark:text-blue-400">
                                                <iconify-icon icon="lucide:building-2" class="text-sm"></iconify-icon>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-neutral-800 dark:text-neutral-200">
                                                    {{ optional($firstScope->university)->name ?? '—' }}
                                                </div>
                                                <div class="mt-0.5 text-[11px] text-neutral-400">
                                                    {{ $scopeGroup->count() }} {{ \Illuminate\Support\Str::plural('campus', $scopeGroup->count()) }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Campuses --}}
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse($scopeGroup as $scopeItem)
                                                @if(optional($scopeItem->campus)->name)
                                                    <span class="inline-flex items-center gap-1 rounded-md border border-neutral-200 bg-neutral-50 px-2.5 py-1 text-xs font-medium text-neutral-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200">
                                                        <iconify-icon icon="lucide:map-pin" class="text-[11px] text-[#1968b2]"></iconify-icon>
                                                        {{ $scopeItem->campus->name }}
                                                    </span>
                                                @endif
                                            @empty
                                                <span class="text-sm text-neutral-400">—</span>
                                            @endforelse
                                        </div>
                                    </td>

                                    {{-- Actions --}}
                                    <td class="px-5 py-4">
                                        <div class="flex justify-end gap-1">
                                            <button type="button" title="Edit"
                                                @click='openEditScope(@json($scopeData))'
                                                class="inline-flex size-8 items-center justify-center rounded-md text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-neutral-800 dark:hover:text-neutral-200">
                                                <iconify-icon icon="lucide:edit" class="text-[14px]"></iconify-icon>
                                            </button>

                                            <button type="button" title="Delete"
                                                @click='openDeleteModal(@json($scopeData))'
                                                class="inline-flex size-8 items-center justify-center rounded-md text-neutral-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400">
                                                <iconify-icon icon="lucide:trash-2" class="text-[14px]"></iconify-icon>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-14 text-center">
                                        <div class="mx-auto flex size-10 items-center justify-center rounded-lg bg-neutral-100 text-neutral-400 dark:bg-neutral-800">
                                            <iconify-icon icon="lucide:folder-open" class="text-lg"></iconify-icon>
                                        </div>
                                        <h3 class="mt-3 text-sm font-medium text-neutral-800 dark:text-neutral-200">
                                            No campus scopes
                                        </h3>
                                        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                            No campus access scope has been configured yet.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Footer --}}
                <div class="flex flex-col gap-2 border-t border-neutral-200 px-5 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-neutral-800">
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">
                        Showing
                        <span class="font-medium text-neutral-700 dark:text-neutral-300">
                            {{ $assignedCampuses->count() }}
                        </span>
                        {{ \Illuminate\Support\Str::plural('scope permission', $assignedCampuses->count()) }}
                    </span>

                    <span class="inline-flex items-center gap-1.5 text-[11px] text-neutral-400">
                        <iconify-icon icon="lucide:info" class="text-[12px]"></iconify-icon>
                        Changes apply immediately
                    </span>
                </div>
            </div>

        </main>

        {{-- Delete Confirmation Modal --}}
        <div x-show="showDeleteModal" x-cloak x-transition.opacity class="fixed inset-0 z-[99999]">
            <div class="absolute inset-0 bg-neutral-950/40 backdrop-blur-[2px]" @click="closeDeleteModal()"></div>

            <div class="relative flex min-h-full items-center justify-center p-4">
                <div x-show="showDeleteModal" x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                    class="w-full max-w-md rounded-xl border border-neutral-200 bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900">

                    <div class="p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400">
                                <iconify-icon icon="lucide:trash-2" class="text-sm"></iconify-icon>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-neutral-900 dark:text-white">
                                    Delete Scope?
                                </h3>
                                <p class="mt-1 text-xs leading-5 text-neutral-500 dark:text-neutral-400">
                                    This university and campus access scope will be permanently removed.
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-3 dark:border-neutral-800 dark:bg-neutral-800/50">
                            <div class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                x-text="selectedScope?.university"></div>
                            <div class="mt-1 text-xs text-neutral-500 dark:text-neutral-400"
                                x-text="selectedScope?.campus || 'No campuses'"></div>
                        </div>

                        <div class="mt-5 flex justify-end gap-2">
                            <form method="POST"
                                :action="selectedScope
                                    ? '{{ route('role.providers.scopes.delete', [$role, $provider, '__SCOPE__']) }}'.replace('__SCOPE__', selectedScope.id)
                                    : '#'">
                                @csrf
                                @method('DELETE')

                                <button type="button" @click="closeDeleteModal()"
                                    class="rounded-lg border border-neutral-200 px-4 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                                    Cancel
                                </button>

                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700">
                                    <iconify-icon icon="lucide:trash-2" class="text-[13px]"></iconify-icon>
                                    <span>Delete</span>
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
@endsection