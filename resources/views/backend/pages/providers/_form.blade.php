@php

    /*
        |--------------------------------------------------------------------------
        | Form Mode
        |--------------------------------------------------------------------------
        */

    $isEdit = $formMode === 'edit' && $provider;

    /*
        |--------------------------------------------------------------------------
        | Existing / Old Values
        |--------------------------------------------------------------------------
        */

    $name = old('name', $provider?->user?->name);

    $shortName = old('short_name', $provider?->short_name);

    $email = old('email', $provider?->user?->email);

    $phone = old('phone', $provider?->phone);

    $countryId = old('country_id', $provider?->country_id);

    $cityId = old('city_id', $provider?->city_id);

    $state = old('state', $provider?->state);

    $address = old('address', $provider?->address);

    $campusSelection = old('campus_ids_submitted')
        ? old('campus_ids', [])
        : old('campus_ids', $assignedCampusIds);

    /*
        |--------------------------------------------------------------------------
        | Cities & Universities For Alpine
        |--------------------------------------------------------------------------
        */

    $citiesForJs = $cities
        ->map(
            fn($city) => [
                'id' => (string) $city->id,
                'name' => $city->name,
                'country_id' => (string) $city->country_id,
            ],
        )
        ->values();

    $campusIdsForJs = collect($campusSelection)->map(fn ($id) => (string) $id);

    $universitiesForJs = $universities->map(fn ($university) => [
        'id' => (string) $university->id,
        'name' => $university->name,
        'campuses' => $university->campuses->map(fn ($campus) => [
            'id' => (string) $campus->id,
            'name' => $campus->name,
        ])->values()->all(),
    ])->values()->all();

    $initialRows = collect($universitiesForJs)
        ->map(function ($university) use ($campusIdsForJs) {
            $campusIds = collect($university['campuses'])
                ->filter(fn ($campus) => $campusIdsForJs->contains($campus['id']))
                ->pluck('id')
                ->values()
                ->all();

            return count($campusIds) ? [
                'universityId' => $university['id'],
                'campusIds' => $campusIds,
            ] : null;
        })
        ->filter()
        ->values()
        ->all();

    $maxAssignmentRows = 20;

@endphp


<div x-data="providerForm({
    countryId: @js($countryId),
    cityId: @js($cityId),
    cities: @js($citiesForJs),
    universities: @js($universitiesForJs),
    initialRows: @js($initialRows),
    formMode: @js($formMode),
})" class="w-full">

    <form
        action="{{ $isEdit
            ? role_route('role.providers.update', ['provider' => $provider->id])
            : role_route('role.providers.store') }}"
        method="POST" @submit="prepareSubmit($event)">

        @csrf
        <input type="hidden" name="campus_ids_submitted" value="1">

        @if ($isEdit)
            @method('PUT')
        @endif


        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">

            <div class="space-y-6 lg:col-span-8">


                {{-- =========================================================
                        PROVIDER INFORMATION
                    ========================================================== --}}

                <div class="rounded-2xl border border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900">

                    <div class="border-b border-neutral-100 p-5 dark:border-neutral-800">

                        <h2 class="text-lg font-semibold text-neutral-800 dark:text-white">
                            Provider Information
                        </h2>

                        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                            Enter the basic provider information.
                        </p>

                    </div>


                    <div class="space-y-5 p-5">

                        {{-- Name / Short Name --}}
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                            <x-form.input-text name="name" label="Provider Name" value="{{ $name }}"
                                placeholder="Enter provider name..." required />

                            <x-form.input-text name="short_name" label="Agency Name" value="{{ $shortName }}"
                                placeholder="e.g. ABC Education..." />

                        </div>


                        {{-- Email / Phone --}}
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                            <x-form.input-text name="email" label="Email Address" type="email"
                                value="{{ $email }}" placeholder="Enter contact email..." />

                            <x-form.input-text name="phone" label="Phone Number" value="{{ $phone }}"
                                placeholder="Enter contact phone..." />

                        </div>

                    </div>

                </div>


                {{-- =========================================================
                        LOCATION
                    ========================================================== --}}

                <div class="rounded-2xl border border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900">

                    <div class="border-b border-neutral-100 p-5 dark:border-neutral-800">

                        <h2 class="text-lg font-semibold text-neutral-800 dark:text-white">
                            Location
                        </h2>

                        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                            Select the provider location.
                        </p>

                    </div>


                    <div class="space-y-5 p-5">

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-3">


                            {{-- Country --}}
                            <div>

                                <label for="country_id"
                                    class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                    Country
                                </label>


                                <select name="country_id" id="country_id" x-model="countryId"
                                    class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-4 text-sm text-neutral-800 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">

                                    <option value="">
                                        Select Country
                                    </option>


                                    @foreach ($countries as $country)
                                        <option value="{{ $country->id }}" @selected((string) $countryId === (string) $country->id)>
                                            {{ $country->name }}
                                        </option>
                                    @endforeach

                                </select>


                                @error('country_id')
                                    <p class="mt-1 text-xs text-red-500">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            {{-- City --}}
                            <div>

                                <label for="city_id"
                                    class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                    City
                                </label>


                                <select name="city_id" id="city_id" x-model="cityId" :disabled="!countryId"
                                    class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-4 text-sm text-neutral-800 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 disabled:cursor-not-allowed disabled:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">

                                    <option value="" x-text="countryId ? 'Select City' : 'Select Country First'">
                                    </option>


                                    <template x-for="city in filteredCities" :key="city.id">

                                        <option :value="city.id" x-text="city.name"></option>

                                    </template>

                                </select>


                                @error('city_id')
                                    <p class="mt-1 text-xs text-red-500">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            {{-- State --}}
                            <x-form.input-text name="state" label="State / Province" value="{{ $state }}"
                                placeholder="Enter state or province..." />

                        </div>


                        {{-- Address --}}
                        <x-form.textarea-input name="address" label="Full Address" rows="3"
                            placeholder="Enter full address..." :value="$address" />

                    </div>

                </div>


                {{-- =========================================================
                        UNIVERSITY & CAMPUS ASSIGNMENT (REPEATABLE ROWS)
                    ========================================================== --}}

                <div class="rounded-2xl border border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900">

                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-100 p-5 dark:border-neutral-800">

                        <div>
                            <h2 class="text-lg font-semibold text-neutral-800 dark:text-white">
                                University & Campus Assignment
                            </h2>
                            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                                Select a university and one or more campuses per row. At least one row is required.
                            </p>
                        </div>

                        <button type="button" @click="addRow()" :disabled="rows.length >= {{ $maxAssignmentRows }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-brand-600 bg-white px-3.5 py-2 text-sm font-semibold text-brand-600 transition hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-neutral-900 dark:text-brand-400 dark:hover:bg-neutral-800">
                            <span>+ Add New</span>
                        </button>

                    </div>


                    <div class="space-y-4 p-5">

                        @for ($slot = 0; $slot < $maxAssignmentRows; $slot++)
                            <template x-if="rows[{{ $slot }}] !== undefined">
                            <div class="rounded-xl border border-neutral-200 bg-neutral-50/50 p-4 dark:border-neutral-700 dark:bg-neutral-800/40">

                                <div class="mb-3 flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400"
                                        x-text="'Assign #' + ({{ $slot }} + 1)"></span>

                                    <button type="button" @click="removeRow({{ $slot }})"
                                        x-show="rows.length > 1"
                                        class="text-xs font-semibold text-red-600 transition hover:text-red-700 dark:text-red-400">
                                        Remove
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-start">

                                
                                    {{-- University Select --}}
                                    <div class="md:col-span-5">
                                        
                                            <x-form.searchable-select
                                                name="assignment_university_{{ $slot }}"
                                                :options="$universities->map(fn ($university) => ['key' => (string) $university->id, 'text' => $university->name])->values()->all()"
                                                placeholder="Select University"
                                                label="Select University"
                                                x-model="rows[{{ $slot }}].universityId"
                                                x-on:change="onRowUniversityChange({{ $slot }}, $event.detail)" />
                                    </div>

                                    {{-- Campus Multi-Select --}}
                                    <div class="md:col-span-7">
                                        <div x-show="rows[{{ $slot }}]?.universityId" x-cloak>
                                            <x-form.multi-select
                                                id="provider-row-campuses-{{ $slot }}"
                                                name="row_campus_ids_{{ $slot }}[]"
                                                label="Campuses"
                                                :options="[]"
                                                :selected="[]"
                                                :use-old="false"
                                                placeholder="Select one or more campuses..." />
                                        </div>

                                        <div x-show="!rows[{{ $slot }}]?.universityId"
                                            class="mt-6 flex h-11 items-center rounded-lg border border-neutral-200 bg-white px-4 text-sm text-neutral-400 dark:border-neutral-700 dark:bg-neutral-900">
                                            Select a university first...
                                        </div>
                                    </div>

                                </div>

                                <div x-show="rows[{{ $slot }}]?.universityId && getCampusesForUniversity(rows[{{ $slot }}]?.universityId).length === 0"
                                    x-cloak
                                    class="mt-3 rounded-lg border border-dashed border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
                                    No campuses are registered under this university.
                                </div>

                                <p x-show="rows[{{ $slot }}]?.error" x-cloak
                                    class="mt-2 text-xs text-red-600 dark:text-red-400"
                                    x-text="rows[{{ $slot }}]?.error"></p>

                            </div>
                            </template>
                        @endfor

                        @error('campus_ids')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        @error('campus_ids.*')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>

                </div>


                <div>

                    <button type="submit" :disabled="submitting"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500 disabled:cursor-not-allowed disabled:opacity-70">

                        <span
                            x-text="submitting
                                    ? (formMode === 'edit'
                                        ? 'Updating Provider...'
                                        : 'Creating Provider...')
                                    : (formMode === 'edit'
                                        ? 'Update Provider'
                                        : 'Create Provider')"></span>

                    </button>

                </div>

            </div>

        </div>

    </form>


    {{-- ================================================================
            ALPINE.JS
        ================================================================= --}}

    <script>
        function providerForm(config) {
            let uidCounter = 1;

            function makeRow(initial = {}) {
                return {
                    uid: uidCounter++,
                    universityId: initial.universityId ? String(initial.universityId) : '',
                    campusIds: Array.isArray(initial.campusIds)
                        ? initial.campusIds.map(id => String(id))
                        : [],
                    error: '',
                };
            }

            const hydratedRows = Array.isArray(config.initialRows) && config.initialRows.length
                ? config.initialRows.map(item => makeRow(item))
                : [makeRow()];

            return {

                /*
                |--------------------------------------------------------------------------
                | Form State
                |--------------------------------------------------------------------------
                */

                countryId: config.countryId ?? '',

                cityId: config.cityId ?? '',

                cities: Array.isArray(config.cities) ? config.cities : [],

                universities: Array.isArray(config.universities) ? config.universities : [],

                rows: hydratedRows,

                formMode: config.formMode ?? 'create',

                submitting: false,


                /*
                |--------------------------------------------------------------------------
                | Computed
                |--------------------------------------------------------------------------
                */

                get filteredCities() {
                    if (!this.countryId) {
                        return [];
                    }

                    return this.cities.filter((city) => {
                        return String(city.country_id) === String(this.countryId);
                    });
                },

                /*
                |--------------------------------------------------------------------------
                | Initialize
                |--------------------------------------------------------------------------
                */

                init() {
                    this.syncCitySelection();

                    this.$watch('countryId', () => {
                        this.syncCitySelection();
                    });

                    this.$nextTick(() => {
                        this.syncAllRowCampusSelects();
                    });
                },


                /*
                |--------------------------------------------------------------------------
                | City Helpers
                |--------------------------------------------------------------------------
                */

                syncCitySelection() {
                    if (!this.cityId) {
                        return;
                    }

                    const matched = this.filteredCities.some((city) => {
                        return String(city.id) === String(this.cityId);
                    });

                    if (!matched) {
                        this.cityId = '';
                    }
                },


                /*
                |--------------------------------------------------------------------------
                | University & Campus Row Helpers
                |--------------------------------------------------------------------------
                */

                getCampusesForUniversity(universityId) {
                    if (!universityId) {
                        return [];
                    }

                    const university = this.universities.find(
                        item => String(item.id) === String(universityId)
                    );

                    return university && Array.isArray(university.campuses)
                        ? university.campuses
                        : [];
                },

                availableUniversitiesForRow(rowIndex) {
                    const currentRow = this.rows[rowIndex];
                    const currentId = currentRow ? String(currentRow.universityId) : '';

                    const usedElsewhere = new Set(
                        this.rows
                            .filter((_, idx) => idx !== rowIndex)
                            .map(r => String(r.universityId))
                            .filter(Boolean)
                    );

                    return this.universities.filter(uni => {
                        const id = String(uni.id);
                        return id === currentId || !usedElsewhere.has(id);
                    });
                },

                onRowUniversityChange(rowIndex, newUniversityId) {
                    const row = this.rows[rowIndex];
                    if (!row) {
                        return;
                    }

                    row.universityId = String(newUniversityId || '');
                    row.campusIds = [];
                    row.error = '';

                    this.$nextTick(() => {
                        this.syncRowCampusSelect(rowIndex, []);
                    });
                },

                addRow() {
                    if (this.rows.length >= {{ $maxAssignmentRows }}) {
                        return;
                    }

                    this.rows.push(makeRow());

                    const newIndex = this.rows.length - 1;
                    this.$nextTick(() => {
                        this.syncRowCampusSelect(newIndex, []);
                    });
                },

                removeRow(index) {
                    if (this.rows.length <= 1) {
                        return;
                    }

                    this.snapshotAllRowCampusSelections();
                    this.rows.splice(index, 1);

                    this.$nextTick(() => {
                        this.syncAllRowCampusSelects();
                    });
                },

                readRowCampusIds(rowIndex) {
                    const picker = document.querySelector(
                        `[data-multi-select-id="provider-row-campuses-${rowIndex}"]`
                    );

                    if (!picker) {
                        return this.rows[rowIndex]?.campusIds ?? [];
                    }

                    return Array.from(
                        picker.querySelectorAll(`input[name="row_campus_ids_${rowIndex}[]"]`)
                    ).map(input => String(input.value)).filter(Boolean);
                },

                snapshotAllRowCampusSelections() {
                    this.rows.forEach((row, index) => {
                        row.campusIds = this.readRowCampusIds(index);
                    });
                },

                syncRowCampusSelect(rowIndex, selectedIds = null) {
                    const row = this.rows[rowIndex];
                    if (!row) {
                        return;
                    }

                    const options = this.getCampusesForUniversity(row.universityId);
                    const validIds = new Set(options.map(c => String(c.id)));
                    const chosen = (selectedIds ?? row.campusIds ?? [])
                        .map(id => String(id))
                        .filter(id => validIds.has(id));

                    row.campusIds = chosen;

                    window.dispatchEvent(new CustomEvent('multi-select:update', {
                        detail: {
                            name: `row_campus_ids_${rowIndex}`,
                            id: `provider-row-campuses-${rowIndex}`,
                            options: options,
                            selected: chosen,
                        },
                    }));
                },

                syncAllRowCampusSelects() {
                    this.rows.forEach((_, index) => {
                        this.syncRowCampusSelect(index);
                    });
                },

                prepareSubmit(event) {
                    this.snapshotAllRowCampusSelections();

                    let hasError = false;
                    this.rows.forEach((row) => {
                        row.error = '';

                        if (!row.universityId && row.campusIds.length > 0) {
                            row.error = 'Please select a university for the chosen campuses.';
                            hasError = true;
                        } else if (row.universityId && row.campusIds.length === 0) {
                            const available = this.getCampusesForUniversity(row.universityId);
                            if (available.length > 0) {
                                row.error = 'Please select at least one campus for this university.';
                                hasError = true;
                            }
                        }
                    });

                    if (hasError) {
                        event.preventDefault();
                        this.submitting = false;
                        return;
                    }

                    const form = event.currentTarget;
                    form.querySelectorAll('input[name="campus_ids[]"]').forEach(input => input.remove());

                    const campusIds = [...new Set(
                        this.rows.flatMap(row => row.campusIds.map(id => String(id))).filter(Boolean)
                    )];

                    campusIds.forEach(id => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'campus_ids[]';
                        input.value = id;
                        form.appendChild(input);
                    });

                    this.submitting = true;
                },

            };
        }
    </script>

</div>
