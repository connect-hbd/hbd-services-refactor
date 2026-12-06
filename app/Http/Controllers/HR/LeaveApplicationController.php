<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\HR\Leave\LeaveApplicationRequest;
use App\Models\hrm\Department;
use App\Models\hrm\Employee;
use App\Models\hrm\Leave\LeaveApplication;
use App\Models\hrm\LeaveType;
use App\Models\hrm\Team;
use App\Models\User;
use App\Services\Leave\LeaveApplicationService;
use App\Services\Leave\LeaveApprovalService;
use App\Services\Leave\LeaveBalanceService;
use App\Services\Leave\LeaveCalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LeaveApplicationController extends Controller
{
    public function __construct(
        protected LeaveApplicationService $applicationService,
        protected LeaveApprovalService $approvalService,
        protected LeaveBalanceService $balanceService,
        protected LeaveCalendarService $calendarService,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Admin: Leave Applications
    |--------------------------------------------------------------------------
    */

  public function index(Request $request): View
{
    $filters = $request->validate([
        'status' => ['nullable', 'in:pending,approved,rejected,cancelled'],
        'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
        'leave_type_id' => ['nullable', 'integer', 'exists:leave_types,id'],
        'start_date' => ['nullable', 'date'],
        'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
    ]);

    $applications = $this->applicationService
        ->getAdminApplications($filters)
        ->paginate($filters['per_page'] ?? 10)
        ->withQueryString();

    $employees = Employee::query()
        ->whereHas('user', function ($query) {
            $query->where('role', 'employee');
        })
        ->select(['id', 'user_id', 'employee_id'])
        ->with('user:id,name')
        ->orderBy('employee_id')
        ->get();

    $leaveTypes = LeaveType::query()
        ->select(['id', 'name'])
        ->orderBy('name')
        ->get();

    return view('backend.pages.HR.leaves.index', compact(
        'applications',
        'employees',
        'leaveTypes',
    ));
}

    public function show(LeaveApplication $leaveApplication): View
    {
        $leaveApplication->load([
            'employee',
            'leaveType',
            'reviewer',
            'approvals.user',
            'approvals.fallbackUser',
        ]);

        $user = Auth::user();

        return view('leave.leave-applications.show', [
            'leaveApplication' => $leaveApplication,
            'canApprove' => $this->approvalService
                ->canApprove($leaveApplication, $user),
            'canRevert' => $this->applicationService
                ->canRevert($leaveApplication),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Employee: Apply for Leave
    |--------------------------------------------------------------------------
    */

    public function apply(): View
    {
        $user = Auth::user();

        $leaveTypes = LeaveType::query()
            ->select(['id', 'name', 'max_days_per_year'])
            ->active()
            ->orderBy('name')
            ->get();

        $balances = $this->balanceService
            ->getEmployeeBalances($user);

        return view('leave.leave-applications.apply', compact(
            'leaveTypes',
            'balances',
        ));
    }

    public function store(
        LeaveApplicationRequest $request
    ): RedirectResponse {
        $this->applicationService->submit(
            $request->user(),
            $request->validated(),
            $request->file('attachment'),
        );

        return redirect()
            ->route('leaves.my')
            ->with('success', 'Leave application submitted successfully! Awaiting approval.');
    }

    /*
    |--------------------------------------------------------------------------
    | Employee: My Leave History
    |--------------------------------------------------------------------------
    */

    public function myLeaves(Request $request): View
    {
        $filters = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        $month = $filters['month'] ?? now()->month;
        $year = $filters['year'] ?? now()->year;

        $applications = $user->leaveApplications()
            ->with('leaveType')
            ->whereYear('start_date', $year)
            ->whereMonth('start_date', $month)
            ->latest()
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        $availableYears = $user->leaveApplications()
            ->selectRaw('YEAR(start_date) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $availableYears = $availableYears
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('leave.leave-applications.my-leaves', compact(
            'applications',
            'month',
            'year',
            'availableYears',
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Employee: Leave Balance
    |--------------------------------------------------------------------------
    */

    public function balance(): View
    {
        $balances = $this->balanceService
            ->getEmployeeBalances(Auth::user());

        return view('employee.dashboard', compact('balances'));
    }

    /*
    |--------------------------------------------------------------------------
    | Approver: Pending Applications
    |--------------------------------------------------------------------------
    */

    public function approvals(Request $request): View
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $applications = $this->approvalService
            ->getPendingApplications($request->user())
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return view('leave.leave-applications.approvals', compact(
            'applications',
        ));
    }

    public function showApproval(
        LeaveApplication $leaveApplication
    ): View {
        $user = Auth::user();

        abort_unless(
            $this->approvalService->isInWorkflow($leaveApplication, $user),
            403,
            'You are not authorized to view this approval request.'
        );

        $leaveApplication->load([
            'employee',
            'leaveType',
            'approvals.user',
            'approvals.fallbackUser',
            'approvals.actor',
        ]);

        return view('leave.leave-applications.show-approval', [
            'leaveApplication' => $leaveApplication,
            'canApprove' => $this->approvalService
                ->canApprove($leaveApplication, $user),
        ]);
    }

    public function processApprovalAction(
        Request $request,
        LeaveApplication $leaveApplication
    ): RedirectResponse {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->applicationService->processWorkflowAction(
            $leaveApplication,
            $request->user(),
            $validated['action'],
            $validated['comments'] ?? null,
        );

        return redirect()
            ->route('leaves.approvals')
            ->with('success', 'Approval action recorded successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Admin: Approve / Reject
    |--------------------------------------------------------------------------
    */

    public function approve(
        Request $request,
        LeaveApplication $leaveApplication
    ): RedirectResponse {
        $validated = $request->validate([
            'review_comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->applicationService->approve(
            $leaveApplication,
            $request->user(),
            $validated['review_comments'] ?? null,
        );

        return redirect()
            ->route('leave-applications.index')
            ->with('success', 'Leave application approved successfully.');
    }

    public function reject(
        Request $request,
        LeaveApplication $leaveApplication
    ): RedirectResponse {
        $validated = $request->validate([
            'review_comments' => ['required', 'string', 'max:1000'],
        ]);

        $this->applicationService->reject(
            $leaveApplication,
            $request->user(),
            $validated['review_comments'],
        );

        return redirect()
            ->route('leave-applications.index')
            ->with('success', 'Leave application rejected successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Employee: Cancel Application
    |--------------------------------------------------------------------------
    */

    public function cancel(
        LeaveApplication $leaveApplication
    ): RedirectResponse {
        $this->applicationService->cancel(
            $leaveApplication,
            Auth::user(),
        );

        return back()->with(
            'success',
            'Leave application cancelled successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Admin: Revert Approved Leave
    |--------------------------------------------------------------------------
    */

    public function revert(
        LeaveApplication $leaveApplication
    ): RedirectResponse {
        $this->applicationService->revert($leaveApplication);

        return back()->with(
            'success',
            'Leave reverted to pending successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Admin: Leave Calendar
    |--------------------------------------------------------------------------
    */

    public function calendar(Request $request): View|\Illuminate\Http\JsonResponse
    {
        $filters = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ]);

        $departments = Department::query()
            ->select(['id', 'name'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $teams = Team::query()
            ->select(['id', 'name'])
            ->when(
                !empty($filters['department_id']),
                fn($query) => $query->where(
                    'department_id',
                    $filters['department_id']
                )
            )
            ->orderBy('name')
            ->get();

        $leaves = $this->calendarService
            ->getCalendarLeaves($filters);

        if ($request->ajax()) {
            return response()->json([
                'leaves' => $leaves,
                'teams' => $teams,
            ]);
        }

        return view('leave.leave-applications.calendar', compact(
            'leaves',
            'departments',
            'teams',
        ));
    }
}
