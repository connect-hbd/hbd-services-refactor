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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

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
    | Admin / HR
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $canManage = $this->canManage($user);
        $canApprove = $this->canApprove($user);
        $canReject = $this->canReject($user);
        $canViewAll = $this->canViewAll($user);
        $canViewOwn = $user->can('leave-application.view-own')
            || $user->can('leave-application.create');

        abort_unless($canViewAll || $canViewOwn, 403);

        $employee = $user->employee;

        abort_if(
            ! $canViewAll && ! $employee,
            403,
            'No employee profile is linked to your account.'
        );

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected,cancelled'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'leave_type_id' => ['nullable', 'integer', 'exists:leave_types,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if ($canViewAll) {
            $applications = $this->applicationService->getAdminApplications($filters);
        } else {
            $filters['employee_id'] = $employee->id;
            $applications = $this->applicationService->getEmployeeApplications($employee, $filters);
        }

        $rows = collect($applications->items())
            ->map(fn (LeaveApplication $application) => $this->serializeApplication(
                $application,
                $user,
            ))
            ->values()
            ->all();

        $pagination = [
            'current_page' => $applications->currentPage(),
            'last_page' => max(1, $applications->lastPage()),
            'from' => $applications->firstItem() ?? 0,
            'to' => $applications->lastItem() ?? 0,
            'total' => $applications->total(),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $rows,
                'pagination' => $pagination,
            ]);
        }

        $leaveTypes = LeaveType::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('backend.pages.HR.leaves.index', [
            'rows' => $rows,
            'pagination' => $pagination,
            'leaveTypes' => $leaveTypes,
            'filters' => $filters,
            'canApprove' => $canApprove,
            'canReject' => $canReject,
            'canViewAll' => $canViewAll,
            'canApply' => $user->can('leave-application.create') || $canManage,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $canManage = $this->canManage($user);
        $actingEmployee = $user->employee;

        abort_unless(
            $user->can('leave-application.create') || $canManage,
            403
        );

        abort_if(
            ! $canManage && ! $actingEmployee,
            403,
            'No employee profile is linked to your account.'
        );

        return view('backend.pages.HR.leaves.create', $this->formData(
            $request,
            null,
            $actingEmployee,
            $canManage
        ));
    }

    public function store(LeaveApplicationRequest $request): RedirectResponse
    {
        abort_unless(
            $request->user()->can('leave-application.create') || $this->canManage($request->user()),
            403
        );

        $employee = $this->resolveEmployeeForWrite($request);

        $application = $this->applicationService->submit(
            $employee,
            $request->validated(),
            $request->file('attachment'),
        );

        return redirect()
            ->route('role.leave-applications.show', [
                'role' => $request->route('role'),
                'leaveApplication' => $application->id,
            ])
            ->with('success', 'Leave application submitted successfully. Awaiting approval.');
    }

    public function show(Request $request, string $role, LeaveApplication $leaveApplication): View
    {
        $user = $request->user();

        $leaveApplication->load([
            'employee.currentEmployment.designation',
            'employee.user',
            'leaveType',
            'reviewer',
        ]);

        $isOwner = $this->isOwnApplication($user, $leaveApplication);
        $canViewOwn = $user->can('leave-application.view-own')
            || $user->can('leave-application.create');

        abort_unless(
            ($isOwner && $canViewOwn) || $this->canViewAll($user),
            403
        );

        return view('backend.pages.HR.leaves.show', [
            'leaveApplication' => $leaveApplication,
            'isOwner' => $isOwner,
            'canApprove' => $leaveApplication->isPending() && $this->approvalService->canApprove($user),
            'canReject' => $leaveApplication->isPending() && $this->approvalService->canReject($user),
            'canRevert' => $this->applicationService->canRevert($leaveApplication),
            'canManage' => $this->canManage($user),
        ]);
    }

    public function edit(Request $request, string $role, LeaveApplication $leaveApplication): View
    {
        $user = $request->user();

        abort_unless($leaveApplication->isPending(), 403, 'Only pending applications can be edited.');
        abort_unless(
            $this->canEdit($user, $leaveApplication),
            403
        );

        $leaveApplication->load(['employee', 'leaveType']);

        return view('backend.pages.HR.leaves.edit', $this->formData(
            $request,
            $leaveApplication,
            $leaveApplication->employee,
            $this->canManage($user)
        ));
    }

    public function update(
        LeaveApplicationRequest $request,
        string $role,
        LeaveApplication $leaveApplication
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($leaveApplication->isPending(), 403, 'Only pending applications can be edited.');
        abort_unless(
            $this->canEdit($user, $leaveApplication),
            403
        );

        $this->applicationService->update(
            $leaveApplication,
            $request->validated(),
            $request->file('attachment'),
        );

        return redirect()
            ->route('role.leave-applications.show', [
                'role' => $request->route('role'),
                'leaveApplication' => $leaveApplication->id,
            ])
            ->with('success', 'Leave application updated successfully.');
    }

    public function destroy(Request $request, string $role, LeaveApplication $leaveApplication): RedirectResponse
    {
        $user = $request->user();

        $canDeleteOwn = $this->isOwnApplication($user, $leaveApplication)
            && $user->can('leave-application.delete');

        abort_unless($canDeleteOwn || $this->canManage($user), 403);

        $this->applicationService->destroyApplication($leaveApplication);

        return redirect(role_route('role.leave-applications.index'))
            ->with('success', 'Leave application deleted successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Employee self-service
    |--------------------------------------------------------------------------
    */

    public function balance(Request $request): View
    {
        $employee = $this->currentEmployee($request->user());

        $year = (int) $request->input('year', now()->year);

        $balances = $this->balanceService
            ->getBalancesForEmployee($employee, $year);

        return view('backend.pages.HR.leaves.balance', [
            'balances' => $balances,
            'employee' => $employee,
            'year' => $year,
        ]);
    }

    public function cancel(Request $request, string $role, LeaveApplication $leaveApplication): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user->can('leave-application.cancel') || $this->canManage($user),
            403
        );

        $this->applicationService->cancel(
            $leaveApplication,
            $this->currentEmployee($user),
        );

        return back()->with('success', 'Leave application cancelled successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Approval actions
    |--------------------------------------------------------------------------
    */

    public function approve(Request $request, string $role, LeaveApplication $leaveApplication): RedirectResponse
    {
        abort_unless($this->canApprove($request->user()), 403);

        $validated = $request->validate([
            'review_comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->applicationService->approve(
            $leaveApplication,
            $request->user(),
            $validated['review_comments'] ?? null,
        );

        return back()->with('success', 'Leave application approved successfully.');
    }

    public function reject(Request $request, string $role, LeaveApplication $leaveApplication): RedirectResponse
    {
        abort_unless($this->canReject($request->user()), 403);

        $validated = $request->validate([
            'review_comments' => ['required', 'string', 'max:1000'],
        ]);

        $this->applicationService->reject(
            $leaveApplication,
            $request->user(),
            $validated['review_comments'],
        );

        return back()->with('success', 'Leave application rejected successfully.');
    }

    public function revert(Request $request, string $role, LeaveApplication $leaveApplication): RedirectResponse
    {
        abort_unless($this->canReview($request->user()), 403);

        $this->applicationService->revert($leaveApplication);

        return back()->with('success', 'Leave reverted to pending successfully.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        abort_unless($this->canReview($request->user()), 403);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:leave_applications,id'],
            'action' => ['required', 'in:approve,reject'],
            'review_comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $comments = $validated['review_comments'] ?? null;
        $succeeded = 0;

        $applications = LeaveApplication::query()
            ->whereIn('id', $validated['ids'])
            ->pending()
            ->get();

        foreach ($applications as $application) {
            try {
                if ($validated['action'] === 'approve') {
                    $this->applicationService->approve(
                        $application,
                        $request->user(),
                        $comments,
                    );
                } else {
                    $this->applicationService->reject(
                        $application,
                        $request->user(),
                        $comments ?: 'Bulk rejection',
                    );
                }

                $succeeded++;
            } catch (ValidationException) {
                continue;
            } catch (Throwable) {
                continue;
            }
        }

        return back()->with(
            'success',
            "{$succeeded} leave application(s) processed successfully."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Calendar
    |--------------------------------------------------------------------------
    */

    public function calendar(Request $request): View|JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->can('leave-application.list')
                || $this->canManage($user)
                || $this->canApprove($user),
            403
        );

        $filters = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ]);

        $departments = Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $teams = Team::query()
            ->when(
                ! empty($filters['department_id']),
                fn ($query) => $query->where('department_id', $filters['department_id'])
            )
            ->orderBy('name')
            ->get(['id', 'name', 'department_id']);

        $leaves = $this->calendarService->getCalendarLeaves($filters);

        if ($request->ajax()) {
            return response()->json([
                'leaves' => $leaves,
                'teams' => $teams,
            ]);
        }

        return view('backend.pages.HR.leaves.calendar', [
            'leaves' => $leaves,
            'departments' => $departments,
            'teams' => $teams,
            'filters' => $filters,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    protected function formData(
        Request $request,
        ?LeaveApplication $application,
        ?Employee $balanceEmployee,
        bool $canManage
    ): array {
        $actingEmployee = $request->user()->employee;

        $balances = $balanceEmployee
            ? $this->balanceService->getBalancesForEmployee(
                $balanceEmployee,
                $application?->start_date?->year ?? now()->year
            )
            : collect();

        $employees = $canManage
            ? Employee::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name'])
            : collect();

        return [
            'application' => $application,
            'leaveTypes' => LeaveType::query()->active()->orderBy('name')->get(),
            'balances' => $balances,
            'employees' => $employees,
            'actingEmployee' => $actingEmployee,
            'canManage' => $canManage,
        ];
    }

    protected function resolveEmployeeForWrite(Request $request): Employee
    {
        if ($this->canManage($request->user()) && $request->filled('employee_id')) {
            return Employee::query()->findOrFail($request->input('employee_id'));
        }

        return $this->currentEmployee($request->user());
    }

    protected function currentEmployee(User $user): Employee
    {
        return $user->employee
            ?? abort(403, 'No employee profile is linked to your account.');
    }

    protected function isOwnApplication(User $user, LeaveApplication $application): bool
    {
        return $user->employee !== null
            && (int) $user->employee->id === (int) $application->employee_id;
    }

    protected function canEdit(User $user, LeaveApplication $application): bool
    {
        $isOwner = $this->isOwnApplication($user, $application);

        return ($isOwner && $user->can('leave-application.create'))
            || $this->canManage($user);
    }

    protected function canManage(User $user): bool
    {
        return $user->can('leave-application.manage');
    }

    protected function canViewAll(User $user): bool
    {
        return $this->canManage($user)
            || $this->canReview($user)
            || $user->can('leave-application.list')
            || $user->can('leave-application.view');
    }

    protected function canReview(User $user): bool
    {
        return $this->canApprove($user) || $this->canReject($user);
    }

    protected function canApprove(User $user): bool
    {
        return $user->can('leave-application.approve')
            || $user->can('leave-application.manage');
    }

    protected function canReject(User $user): bool
    {
        return $user->can('leave-application.reject')
            || $user->can('leave-application.manage');
    }

    protected function serializeApplication(
        LeaveApplication $application,
        User $user
    ): array {
        $slug = $application->leaveType?->slug
            ?: Str::slug((string) $application->leaveType?->name);

        $isOwner = $this->isOwnApplication($user, $application);

        return [
            'id' => $application->id,
            'employee' => $application->employee?->full_name ?? '—',
            'designation' => $application->employee?->currentEmployment?->designation?->name ?? '—',
            'leave_type' => $application->leaveType?->name ?? '—',
            'type' => (string) $application->leave_type_id,
            'typeColor' => $this->typeColor($slug),
            'start_date' => $application->start_date?->format('d M Y') ?? '—',
            'end_date' => $application->end_date?->format('d M Y') ?? '—',
            'total_days' => $this->formatDays((float) $application->total_days),
            'is_half_day' => (bool) $application->is_half_day,
            'half_day_type' => $application->half_day_type,
            'reason' => $application->reason,
            'applied_at' => $application->applied_at?->format('d M Y') ?? '—',
            'status' => $application->status,
            'review_comments' => $application->review_comments,
            'can_cancel' => $isOwner
                && $application->isPending()
                && ($user->can('leave-application.cancel') || $this->canManage($user)),
            'approve_url' => role_route('role.leave-applications.approve', [
                'leaveApplication' => $application->id,
            ]),
            'reject_url' => role_route('role.leave-applications.reject', [
                'leaveApplication' => $application->id,
            ]),
            'cancel_url' => role_route('role.leave-applications.cancel', [
                'leaveApplication' => $application->id,
            ]),
        ];
    }

    protected function typeColor(?string $slug): string
    {
        return [
            'casual' => 'bg-blue-50 text-blue-600',
            'sick' => 'bg-rose-50 text-rose-600',
            'annual' => 'bg-purple-50 text-purple-600',
            'earned' => 'bg-amber-50 text-amber-600',
            'maternity' => 'bg-pink-50 text-pink-600',
            'unpaid' => 'bg-neutral-100 text-neutral-600',
        ][$slug] ?? 'bg-slate-50 text-slate-600';
    }

    protected function formatDays(float $days): string
    {
        return rtrim(rtrim(number_format($days, 2, '.', ''), '0'), '.');
    }
}
