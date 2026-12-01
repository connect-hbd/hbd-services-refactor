@extends('backend.layouts.app')

@section('content')


     <form
        action="{{ role_route('role.campuses.update', ['campus' => $campus]) }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf
        @method('PUT')

        <div class="max-w-6xl mx-auto space-y-8">
            <div
                class="sticky top-19 z-999999 rounded-2xl flex items-center justify-between border border-neutral-100 bg-white px-6 py-4.5 dark:border-neutral-800 dark:bg-neutral-900/50">

                <div>

                    <h2 class="text-base font-semibold text-neutral-900 dark:text-white">
                        Manage Campuses
                    </h2>

                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Specify institutional affiliation and basic campus credentials.
                    </p>

                </div>

                {{-- Save --}}

                <div>
                    <button type="submit"
                    class="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">
                    Update Campus
                </button>
                </div>

            </div>

            @include('backend.pages.campuses._form')


        </div>

    </form>

@endsection