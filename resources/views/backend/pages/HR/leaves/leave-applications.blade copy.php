@extends('backend.layouts.app')

@section('content')


@endsection

@extends('layouts.app')

@section('title', 'Leave Applications Management')

@section('content')


    {{-- APPROVE MODAL --}}
    <div id="approveModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-opacity-75 dark:bg-black/70" onclick="closeApproveModal()"></div>

            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full p-8">
                <div class="text-center mb-6">
                    <div
                        class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100 dark:bg-green-900/40 mb-4">
                        <svg class="h-10 w-10 text-green-600 dark:text-green-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">Approve Leave Application?</h3>
                </div>

                <div class="mb-8">
                    <p class="text-gray-600 dark:text-gray-300 text-center">
                        Are you sure you want to approve this leave request?
                    </p>
                    <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                        <p class="text-sm"><strong>Employee:</strong> <span id="approveEmployeeName"></span></p>
                        <p class="text-sm"><strong>Type:</strong> <span id="approveLeaveType"></span></p>
                        <p class="text-sm"><strong>Days:</strong> <span id="approveDays"></span> days</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Approval comment <span class="text-red-500">*</span>
                        </label>
                        <textarea id="approveComments" rows="4" required
                            class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="Please provide a comment for this approval..."></textarea>
                        <p id="approveCommentsError" class="mt-1 text-xs text-red-600 dark:text-red-400 hidden">
                            Please provide an approval comment.
                        </p>
                    </div>

                    <div class="flex gap-4 justify-center">
                        <button type="button" onclick="closeApproveModal()"
                            class="px-4 md:px-6 lg:px-8 py-2 md:py-2.5 rounded-xl text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 font-semibold transition">
                            Cancel
                        </button>

                        <button type="button" onclick="confirmApprove()"
                            class="px-4 md:px-6 lg:px-8 py-2 md:py-2.5 rounded-xl font-bold text-white shadow-lg transition transform hover:-translate-y-0.5 bg-gradient-to-r from-[#00B795] to-[#00D4B0] hover:from-[#009d7f] hover:to-[#00c0a3]">
                            Yes, Approve
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- REJECT MODAL --}}
    <div id="rejectModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-opacity-75 dark:bg-black/70" onclick="closeRejectModal()"></div>

            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full p-8">
                <div class="text-center mb-6">
                    <div
                        class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 dark:bg-red-900/40 mb-4">
                        <svg class="h-10 w-10 text-red-600 dark:text-red-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">Reject Leave Application?</h3>
                </div>

                <div class="text-center mb-8">
                    <p class="text-gray-600 dark:text-gray-300">
                        Are you sure you want to reject this leave request?
                    </p>
                    <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                        <p class="text-sm"><strong>Employee:</strong> <span id="rejectEmployeeName"></span></p>
                        <p class="text-sm"><strong>Type:</strong> <span id="rejectLeaveType"></span></p>
                        <p class="text-sm"><strong>Days:</strong> <span id="rejectDays"></span> days</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Reason for rejection <span class="text-red-500">*</span>
                        </label>
                        <textarea id="rejectComments" rows="4" required
                            class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-red-500 focus:border-red-500"
                            placeholder="Please explain why this leave is rejected..."></textarea>
                    </div>

                    <div class="flex gap-4 justify-center">
                        <button type="button" onclick="closeRejectModal()"
                            class="px-4 md:px-6 lg:px-8 py-2 md:py-2.5 rounded-xl text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 font-semibold transition">
                            Cancel
                        </button>

                        <button type="button" onclick="confirmReject()"
                            class="px-4 md:px-6 lg:px-8 py-2 md:py-2.5 rounded-xl font-bold text-white shadow-lg transition transform hover:-translate-y-0.5 bg-gradient-to-r from-red-500 to-rose-600 hover:from-red-600 hover:to-rose-700">
                            Yes, Reject
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- REVERT MODAL --}}
    <div id="revertModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-opacity-75 dark:bg-black/70" onclick="closeRevertModal()"></div>

            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full p-8">
                <div class="text-center mb-6">
                    <div
                        class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-amber-100 dark:bg-amber-900/40 mb-4">
                        <svg class="h-10 w-10 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 10h10a4 4 0 0 1 0 8h-1m0 0 3-3m-3 3 3 3M3 10l3-3m-3 3 3 3" />
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">Revert Leave Application?</h3>
                </div>

                <div class="mb-8">
                    <p class="text-gray-600 dark:text-gray-300 text-center">
                        This will change the leave status back to pending for re-approval.
                    </p>
                    <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                        <p class="text-sm"><strong>Employee:</strong> <span id="revertEmployeeName"></span></p>
                        <p class="text-sm"><strong>Type:</strong> <span id="revertLeaveType"></span></p>
                        <p class="text-sm"><strong>Days:</strong> <span id="revertDays"></span> days</p>
                    </div>
                </div>

                <div class="flex gap-4 justify-center">
                    <button type="button" onclick="closeRevertModal()"
                        class="px-4 md:px-6 lg:px-8 py-2 md:py-2.5 rounded-xl text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 font-semibold transition">
                        Cancel
                    </button>

                    <button type="button" onclick="confirmRevert()"
                        class="px-4 md:px-6 lg:px-8 py-2 md:py-2.5 rounded-xl font-bold text-white shadow-lg transition transform hover:-translate-y-0.5 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700">
                        Yes, Revert
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
