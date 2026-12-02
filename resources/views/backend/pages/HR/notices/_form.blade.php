
@extends('backend.layouts.app')

@section('content')
    @php
        $isEdit = isset($notice->id);
        $role = request()->route('role');
    @endphp

    <div class="mx-auto max-w-3xl pb-12">

        {{-- Header --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-neutral-800 dark:text-white">
                    {{ $isEdit ? 'Edit Notice' : 'Create Notice' }}
                </h1>

                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    {{ $isEdit
                        ? 'Update notice details and publication settings.'
                        : 'Create and publish an important notice for employees.' }}
                </p>
            </div>

            <a href="{{ role_route('role.notices.index', ['role' => $role]) }}"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                <iconify-icon icon="heroicons-outline:arrow-left"></iconify-icon>
                Back to Notices
            </a>
        </div>

        {{-- Form Container --}}
        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900">

            <div class="border-b border-neutral-200 px-6 py-5 dark:border-neutral-800">
                <h2 class="text-base font-semibold text-neutral-800 dark:text-white">
                    Notice Information
                </h2>

                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Enter notice title, details, publication dates and settings.
                </p>
            </div>

            <form
                action="{{ $isEdit
                    ? role_route('role.notices.update', ['role' => $role, 'notice' => $notice->id])
                    : role_route('role.notices.store', ['role' => $role]) }}"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-6 p-6">

                @csrf

                @if ($isEdit)
                    @method('PATCH')
                @endif

                {{-- Notice Title --}}
                <div>
                    <label for="title"
                        class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Notice Title <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                        name="title"
                        id="title"
                        value="{{ old('title', $notice->title ?? '') }}"
                        maxlength="255"
                        placeholder="e.g., Important Office Announcement"
                        required
                        autofocus
                        class="h-11 w-full rounded-lg border border-neutral-300 bg-transparent px-4 py-2.5 text-sm text-neutral-800 shadow-theme-xs placeholder:text-neutral-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white/90">

                    @error('title')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Publication Dates --}}
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

                    {{-- Publish Date --}}
                    <div>
                        <label for="publish_date"
                            class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                            Publish Date
                        </label>

                        <x-form.date-picker
                            id="publish_date"
                            name="publish_date"
                            placeholder="Select publish date"
                            :default-date="old('publish_date', isset($notice->publish_date) ? $notice->publish_date->format('Y-m-d') : null)"
                        />

                        <p class="mt-1 text-xs text-neutral-500">
                            Leave empty to publish immediately.
                        </p>

                        @error('publish_date')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Expiry Date --}}
                    <div>
                        <label for="expiry_date"
                            class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                            Expiry Date
                        </label>

                        <x-form.date-picker
                            id="expiry_date"
                            name="expiry_date"
                            placeholder="Select expiry date"
                            :default-date="old('expiry_date', isset($notice->expiry_date) ? $notice->expiry_date->format('Y-m-d') : null)"
                        />

                        <p class="mt-1 text-xs text-neutral-500">
                            Leave empty if the notice never expires.
                        </p>

                        @error('expiry_date')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Notice Description --}}
                <div>
                    <label for="description"
                        class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Notice Details <span class="text-red-500">*</span>
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        rows="6"
                        required
                        placeholder="Write your notice details here..."
                        class="w-full rounded-lg border border-neutral-300 bg-transparent px-4 py-3 text-sm text-neutral-800 shadow-theme-xs placeholder:text-neutral-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white/90"
                    >{{ old('description', $notice->description ?? '') }}</textarea>

                    @error('description')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Attachment --}}
                <div>
                    <label for="attachment"
                        class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Notice Attachment (Optional)
                    </label>

                    <input type="file"
                        name="attachment"
                        id="attachment"
                        accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                        class="block w-full rounded-lg border border-neutral-300 text-sm text-neutral-600 file:mr-4 file:rounded-l-lg file:border-0 file:bg-neutral-100 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-neutral-700 hover:file:bg-neutral-200 dark:border-neutral-700 dark:text-neutral-400 dark:file:bg-neutral-800 dark:file:text-neutral-200">

                    <p class="mt-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        Accepted formats: PDF, DOC, DOCX, JPG, PNG. Maximum size: 5MB.
                    </p>

                    @if ($isEdit && $notice->attachment)
                        <div class="mt-3 flex items-center justify-between rounded-lg border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-800 dark:bg-neutral-800/50">
                            <div class="flex items-center gap-2 text-sm text-neutral-600 dark:text-neutral-300">
                                <iconify-icon icon="heroicons-outline:paper-clip"></iconify-icon>
                                Current attachment
                            </div>

                            <a href="{{ asset('storage/' . $notice->attachment) }}"
                                target="_blank"
                                class="text-sm font-medium text-brand-600 hover:underline">
                                View File
                            </a>
                        </div>
                    @endif

                    @error('attachment')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Notice Settings --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                    {{-- Pinned Toggle --}}
                    <div class="flex items-center justify-between gap-4 rounded-xl border border-neutral-200 bg-neutral-50/50 p-4 dark:border-neutral-800 dark:bg-neutral-900/50">
                        <div>
                            <label for="is_pinned"
                                class="cursor-pointer text-sm font-semibold text-neutral-800 dark:text-neutral-200">
                                Pin Important Notice
                            </label>

                            <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                Show this notice at the top of the list.
                            </p>
                        </div>

                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                            <input type="hidden" name="is_pinned" value="0">

                            <input type="checkbox"
                                name="is_pinned"
                                value="1"
                                id="is_pinned"
                                class="peer sr-only"
                                {{ (string) old('is_pinned', $isEdit ? (int) $notice->is_pinned : 0) === '1' ? 'checked' : '' }}>

                            <span class="h-6 w-11 rounded-full bg-neutral-300 transition-colors after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-neutral-300 after:bg-white after:transition-transform peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-brand-500/20 dark:bg-neutral-700"></span>
                        </label>
                    </div>

                    {{-- Active Toggle --}}
                    <div class="flex items-center justify-between gap-4 rounded-xl border border-neutral-200 bg-neutral-50/50 p-4 dark:border-neutral-800 dark:bg-neutral-900/50">
                        <div>
                            <label for="is_active"
                                class="cursor-pointer text-sm font-semibold text-neutral-800 dark:text-neutral-200">
                                Notice Status
                            </label>

                            <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                Enable or disable this notice.
                            </p>
                        </div>

                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                            <input type="hidden" name="is_active" value="0">

                            <input type="checkbox"
                                name="is_active"
                                value="1"
                                id="is_active"
                                class="peer sr-only"
                                {{ (string) old('is_active', $isEdit ? (int) $notice->is_active : 1) === '1' ? 'checked' : '' }}>

                            <span class="h-6 w-11 rounded-full bg-neutral-300 transition-colors after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-neutral-300 after:bg-white after:transition-transform peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-brand-500/20 dark:bg-neutral-700"></span>
                        </label>
                    </div>

                </div>

                @error('is_pinned')
                    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                @error('is_active')
                    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                {{-- Action Buttons --}}
                <div class="flex items-center justify-end gap-3 border-t border-neutral-200 pt-4 dark:border-neutral-800">

                    <a href="{{ role_route('role.notices.index', ['role' => $role]) }}"
                        class="inline-flex h-11 items-center justify-center rounded-lg border border-neutral-300 px-5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                        Cancel
                    </a>

                    <button type="submit"
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-600 px-6 text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-700 focus:outline-none focus:ring-3 focus:ring-brand-500/20">
                        {{ $isEdit ? 'Update Notice' : 'Publish Notice' }}
                    </button>

                </div>

            </form>
        </div>
    </div>
@endsection
