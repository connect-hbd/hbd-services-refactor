    @extends('backend.layouts.app')

    @section('content')
        <div>

        {{-- Success Message --}}
        @if (session('success'))
            <div x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 4000)"
                x-show="show"
                x-transition
                class="fixed top-3 right-5 z-[99999] w-full max-w-sm">

                <div class="relative">
                    <button
                        @click="show = false"
                        class="absolute top-3 right-3 z-10 text-neutral-500 hover:text-neutral-700">
                        ✕
                    </button>

                    <x-ui.alert
                        variant="success"
                        title=""
                        message="{{ session('success') }}" />
                </div>
            </div>
        @endif

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">

            @can('notice.manage')
                <div>
                    <h3 class="text-lg font-semibold text-neutral-800 dark:text-white/90">
                        Notice Management
                    </h3>

                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        Create, manage and publish important notices for employees.
                    </p>
                </div>
            @else
                <div>
                    <h3 class="text-lg font-semibold text-neutral-800 dark:text-white/90">
                        HR Notices
                    </h3>

                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        View company announcements and important HR notices.
                    </p>
                </div>
            @endcan

            @can('notice.create')
                <a href="{{ role_route('role.notices.create') }}"
                    class="px-4 py-2 bg-brand-600 text-white rounded-lg text-sm font-medium hover:bg-brand-700 transition-colors">
                    + Create New Notice
                </a>
            @endcan

        </div>

        {{-- Notice Table --}}
        @include('backend.pages.HR.notices.table', ['items' => $notices])

    </div>
    @endsection
