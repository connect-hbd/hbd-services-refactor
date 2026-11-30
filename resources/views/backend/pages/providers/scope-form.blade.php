@php
    $universityPayload = ($universities ?? collect())
        ->map(function ($u) {
            return [
                'id' => (string) $u->id,
                'name' => $u->name,
                'campuses' => ($u->campuses ?? collect())
                    ->map(function ($c) {
                        return [
                            'id' => (string) $c->id,
                            'name' => $c->name,
                        ];
                    })
                    ->values()
                    ->all(),
            ];
        })
        ->values()
        ->all();

    $initialScopes = old('scopes', []);
@endphp

<div x-data="universityCampusScope()" x-init="init()" class="space-y-6">
    <div class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-end">

        {{-- University Dropdown --}}
        <div class="md:col-span-5">
            <label class="mb-1.5 block text-xs font-medium text-neutral-700 dark:text-neutral-300">
                University <span class="text-red-500">*</span>
            </label>

            <select x-model="selectedUniversityId" @change="onUniversityChange()"
                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2.5 text-sm
                       outline-none transition
                       focus:border-[#1968b2] focus:ring-2 focus:ring-[#1968b2]/20
                       dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                :class="selectedUniversityId ? 'text-neutral-900 dark:text-white' : 'text-neutral-400 dark:text-neutral-500'">
                <option value="" class="text-neutral-400">Select University...</option>
                <template x-for="uni in universities" :key="uni.id">
                    <option :value="uni.id" x-text="uni.name" class="text-neutral-900 dark:text-white"></option>
                </template>
            </select>
        </div>

        {{-- Campus Multi-Select --}}
        <div class="md:col-span-7">
            <label class="mb-1.5 block text-xs font-medium text-neutral-700 dark:text-neutral-300">
                Campuses <span class="text-red-500">*</span>
            </label>

            <div class="relative">
                {{-- Disabled Overlay when no university is chosen --}}
                <div x-show="!selectedUniversityId"
                    class="flex h-[42px] w-full cursor-not-allowed items-center rounded-lg border border-neutral-200 bg-neutral-50 px-3 text-sm text-neutral-400 dark:border-neutral-800 dark:bg-neutral-950/50">
                    Select a university first...
                </div>

                {{-- Active Multi-Select --}}
                <div x-show="selectedUniversityId" x-cloak>
                    <x-form.multi-select id="scope-campus-selector" name="_temp_campus_ids[]" label=""
                        placeholder="Select Campuses..." :options="[]" :selected="[]" />
                </div>
            </div>
        </div>

    </div>

    {{-- Empty Campus Warning --}}
    <div x-show="selectedUniversityId && availableCampuses.length === 0" x-transition x-cloak
        class="mt-3 flex items-center gap-2 rounded-lg border border-dashed border-amber-300 bg-amber-50/60 px-3.5 py-2.5 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
        <iconify-icon icon="lucide:alert-circle" class="shrink-0 text-sm"></iconify-icon>
        <span>No campuses are registered under this university.</span>
    </div>

    {{-- Validation Errors --}}
    @error('scopes')
        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('scopes.*')
        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

@push('scripts')
<script>
    function universityCampusScope() {
        return {
            universities: @json($universityPayload),
            addedScopes: @json($initialScopes),

            selectedUniversityId: '',
            selectedCampusIds: [],
            availableCampuses: [],

            init() {
                this.hydrateInitialScopes();

                window.addEventListener('multi-select:change', (event) => {
                    if (event.detail?.id === 'scope-campus-selector') {
                        this.selectedCampusIds = (event.detail.selected || []).map(String);
                    }
                });

                window.addEventListener('university-scope:load', (event) => {
                    this.addedScopes = event.detail?.scopes || [];
                    this.hydrateInitialScopes();
                });
            },

            hydrateInitialScopes() {
                if (!Array.isArray(this.addedScopes) || this.addedScopes.length === 0) {
                    this.selectedUniversityId = '';
                    this.selectedCampusIds = [];
                    this.availableCampuses = [];
                    this.syncMultiSelect([], []);
                    return;
                }

                const firstScope = this.addedScopes[0];
                const uniId = firstScope?.university_id ? String(firstScope.university_id) : '';
                const exists = this.universities.some(u => String(u.id) === uniId);

                this.selectedUniversityId = exists ? uniId : '';
                this.onUniversityChange();
            },

            onUniversityChange() {
                this.selectedCampusIds = [];

                if (!this.selectedUniversityId) {
                    this.availableCampuses = [];
                    this.syncMultiSelect([], []);
                    return;
                }

                const uni = this.universities.find(u => String(u.id) === String(this.selectedUniversityId));
                this.availableCampuses = uni ? uni.campuses : [];

                const existing = (this.addedScopes || []).find(
                    s => String(s.university_id) === String(this.selectedUniversityId)
                );
                const preselectedIds = existing && Array.isArray(existing.campuses)
                    ? existing.campuses.map(c => String(typeof c === 'object' ? c.id : c))
                    : [];

                this.selectedCampusIds = preselectedIds;
                this.syncMultiSelect(this.availableCampuses, preselectedIds);
            },

            syncMultiSelect(options, selected) {
                this.$nextTick(() => {
                    window.dispatchEvent(new CustomEvent('multi-select:sync', {
                        detail: {
                            id: 'scope-campus-selector',
                            options: options,
                            selected: selected,
                        }
                    }));
                });
            },
        };
    }
</script>
@endpush