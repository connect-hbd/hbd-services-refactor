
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

    $oldUniversityId = (string) old('university_id', '');

    $oldCampusIds = collect(old('campus_ids', []))
        ->map(fn ($id) => (string) $id)
        ->values()
        ->all();
@endphp

<div
    x-data="universityCampusScope(
        @js($universityPayload),
        @js($oldUniversityId),
        @js($oldCampusIds)
    )"
    x-init="init()"
    @university-scope:edit.window="loadScope($event.detail)"
    @university-scope:reset.window="resetForm()"
    class="space-y-6"
>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-end">

        {{-- University Dropdown --}}
        <div class="md:col-span-5">

            <label class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                University <span class="text-red-500">*</span>
            </label>

            <select
                name="university_id"
                x-model="selectedUniversityId"
                @change="onUniversityChange()"
                required
                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2.5 text-sm
                       outline-none transition
                       focus:border-[#1968b2] focus:ring-2 focus:ring-[#1968b2]/20
                       dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                :class="selectedUniversityId
                    ? 'text-neutral-900 dark:text-white'
                    : 'text-neutral-400 dark:text-neutral-500'"
            >
                <option value="" class="text-neutral-400">
                    Select University...
                </option>

                <template x-for="uni in universities" :key="uni.id">
                    <option
                        :value="uni.id"
                        x-text="uni.name"
                        class="text-neutral-900 dark:text-white"
                    ></option>
                </template>
            </select>

            @error('university_id')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror

        </div>

      {{-- Campus Multi-Select --}}
<div class="md:col-span-7">

    <div class="relative">

        {{-- Disabled Placeholder --}}
        <div
            x-show="!selectedUniversityId"
            class="flex h-[42px] w-full cursor-not-allowed items-center rounded-lg border border-neutral-200 bg-neutral-50 px-3 text-sm text-neutral-400 dark:border-neutral-800 dark:bg-neutral-950/50"
        >
            Select a university first...
        </div>

        {{-- Existing Multi Select Component --}}
        <div x-show="selectedUniversityId" x-cloak>

            <x-form.multi-select
                id="scope-campus-selector"
                name="campus_ids[]"
                label="Select Campuses"
                :options="[]"
                :selected="old('campus_ids', [])"
                placeholder="Select campuses..."
            />

        </div>

    </div>

    @error('campus_ids')
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror

    @error('campus_ids.*')
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror

</div>

    </div>
</div>

<script>
    function universityCampusScope(
        universities = [],
        oldUniversityId = '',
        oldCampusIds = []
    ) {
        return {
            universities: Array.isArray(universities)
                ? universities
                : [],

            selectedUniversityId: String(oldUniversityId || ''),

            availableCampuses: [],

            selectedCampusIds: Array.isArray(oldCampusIds)
                ? oldCampusIds.map(id => String(id))
                : [],

            init() {
                this.syncCampuses();

                window.addEventListener('university-scope:edit', event => this.loadScope(event.detail));
                window.addEventListener('university-scope:reset', () => this.resetForm());
            },

            onUniversityChange() {
                // Clear previous campus selections.
                this.selectedCampusIds = [];

                // Load campuses belonging to selected university.
                this.syncCampuses();
            },

            syncCampuses() {
                const university = this.universities.find(
                    uni => String(uni.id) === String(this.selectedUniversityId)
                );

                this.availableCampuses =
                    university && Array.isArray(university.campuses)
                        ? university.campuses
                        : [];

                // Remove campus IDs that don't belong to this university.
                const validIds = this.availableCampuses.map(
                    campus => String(campus.id)
                );

                this.selectedCampusIds = this.selectedCampusIds.filter(
                    id => validIds.includes(String(id))
                );

                this.syncMultiSelect(this.selectedCampusIds);
            },

            updateSelectedCampuses(event) {
                this.selectedCampusIds = Array.from(
                    event.target.selectedOptions,
                    option => String(option.value)
                );
            },

            loadScope(scope) {
                // Restore university.
                this.selectedUniversityId = String(
                    scope.university_id || ''
                );

                // Load corresponding campuses.
                this.availableCampuses = [];

                const university = this.universities.find(
                    uni => String(uni.id) === this.selectedUniversityId
                );

                this.availableCampuses =
                    university && Array.isArray(university.campuses)
                        ? university.campuses
                        : [];

                // Restore previously selected campus IDs.
                this.selectedCampusIds = (
                    scope.campus_ids || []
                ).map(id => String(id));
                this.syncMultiSelect(this.selectedCampusIds);
            },

            resetForm() {
                this.selectedUniversityId = '';
                this.selectedCampusIds = [];
                this.availableCampuses = [];
                this.syncMultiSelect([]);
            },

            syncMultiSelect(selected) {
                this.$nextTick(() => {
                    window.dispatchEvent(new CustomEvent('multi-select:update', {
                        detail: {
                            name: 'campus_ids',
                            id: 'scope-campus-selector',
                            options: this.availableCampuses,
                            selected: selected.map(id => String(id)),
                        },
                    }));
                });
            },
        };
    }
</script>
