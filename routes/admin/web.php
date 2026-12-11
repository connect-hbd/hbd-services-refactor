<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CampusController;
use App\Http\Controllers\Admin\CourseCategoryController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CourseIntakeController;
use App\Http\Controllers\Admin\UniversityIntakeController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\ScholarshipController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\UniversityController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\CounsellorController;
use App\Http\Controllers\Admin\LeadsController;
use App\Http\Controllers\Admin\CounsellorBookingController;
use App\Http\Controllers\Admin\DestinationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\HR\BranchController;
use App\Http\Controllers\HR\DepartmentController;
use App\Http\Controllers\HR\DesignationController;
use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\HolidayController;
use App\Http\Controllers\HR\LeaveApplicationController;
use App\Http\Controllers\HR\LeaveTypeController;
use App\Http\Controllers\HR\NoticeController;
use App\Http\Controllers\HR\TeamController;
use App\SEO\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/admin/login', '/login')->name('admin.login.redirect');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/admin/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('admin.logout.redirect');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('{role}')
    ->name('role.')
    ->where(['role' => '[a-z0-9-]+'])
    ->middleware(['auth', 'active.user', 'role.prefix'])
    ->group(function () {

    //dashboard
        Route::get('/dashboard', function () {
            return view('backend.pages.dashboard.index', [
                'title' => 'Dashboard',
            ]);
        })->middleware('permission:dashboard.view')->name('dashboard');

        //SEO
        Route::resource('seo', SeoController::class)->middleware('permission:seo.manage');

        //blogs
        Route::resource('blogs', BlogController::class)->middleware('permission:blog.manage');
        
        //events
        Route::resource('events', EventController::class)->middleware('permission:event.manage');
        Route::get('event-leads', [LeadsController::class, 'eventLeads'])->name('event-leads.index');
        Route::get('event-leads/{eventLead}', [LeadsController::class, 'show'])->name('event-leads.show');
        Route::delete('/event-leads/{eventLead}', [LeadsController::class, 'destroy'])->name('event-leads.destroy');

        //users
        Route::resource('users', UserController::class);
        Route::resource('roles-permissions', RolePermissionController::class);
       
        //Destinations
        Route::get('destinations', [DestinationController::class, 'index'])->name('destinations.index');
        Route::get('destinations/{country}', [DestinationController::class, 'universityList'])->name('destination.universities');

       //universities & campuses
        Route::resource('universities', UniversityController::class);
        Route::get('campuses/cities', [CampusController::class, 'cities'])->name('campuses.cities');
        Route::resource('campuses', CampusController::class);

        //courses
        Route::resource('course-categories', CourseCategoryController::class);
        Route::resource('courses', CourseController::class);

        //intakes & scholarships
        Route::resource('university-intakes', UniversityIntakeController::class);
        Route::resource('course-intakes', CourseIntakeController::class);
        Route::resource('scholarships', ScholarshipController::class);

        //contacts
        Route::resource('contacts', ContactController::class);
        Route::resource('subscribers', SubscriberController::class);       

        //booking session
        Route::get('booking-sessions', [CounsellorBookingController::class, 'index'])->name('booking-sessions.index');
        Route::get('booking-sessions/{bookingId}', [CounsellorBookingController::class, 'show'])->name('booking-sessions.show');
        Route::delete('booking-sessions/{bookingId}', [CounsellorBookingController::class, 'destroy'])->name('booking-sessions.destroy');
        Route::put('booking-sessions/{bookingId}', [CounsellorBookingController::class, 'update'])->name('booking-sessions.update');
       
        //students or leads
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
        Route::get('students/add', [StudentController::class, 'addStudent'])->name('students.add');
        Route::get('students/bulk-import', [StudentController::class, 'bulkImport'])->name('students.import');
        Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');

        //agent or providers
        Route::resource('providers', ProviderController::class)->except(['show']);

        // HR catelogs
        Route::resource('branches', BranchController::class);
        Route::resource('departments', DepartmentController::class);
        Route::resource('designations', DesignationController::class);
        Route::resource('teams', TeamController::class);             
        Route::resource('employees', EmployeeController::class);
       

        // employee profile
        Route::prefix('employees/{employee}')->group(function () {

            // personal / basic information
            Route::put('/basic-information', [EmployeeController::class, 'updateInformation'])->name('update.basic-information');

            // employee information
            Route::put('/employee-profile', [EmployeeController::class, 'updateEmployeeProfile'])->name('update.employee-profile');

            // address & location
            Route::put('/address', [EmployeeController::class, 'updateAddress'])->name('update.address');

            // employment status
            Route::put('/employment-status', [EmployeeController::class, 'updateEmploymentStatus'])->name('update.employment-status');

            // employment details
            Route::put('/employment', [EmployeeController::class, 'updateEmployment'])->name('update.employment');

            // salary
            Route::put('/salary', [EmployeeController::class, 'updateSalary'])->name('update.salary');

            // bank accounts
            Route::put('/bank', [EmployeeController::class, 'updateBank'])->name('update.bank');

            // documents
            Route::put('/documents', [EmployeeController::class, 'updateDocuments'])->name('update.documents');
        });

        Route::get('/employee/profile', [EmployeeController::class, 'employeeProfile'])->name('employee.profile');

        //holidays & leaves
        Route::patch('holidays/{holiday}/toggle', [HolidayController::class,'toggle'])->name('holidays.toggle');
        Route::resource('holidays', HolidayController::class);

        //leave types
        Route::resource('leave-types', LeaveTypeController::class);

        // leave applications
        Route::post('leave-applications/bulk', [LeaveApplicationController::class, 'bulkAction'])->name('leave-applications.bulk');
        Route::post('leave-applications/{leaveApplication}/approve', [LeaveApplicationController::class, 'approve'])->name('leave-applications.approve');
        Route::post('leave-applications/{leaveApplication}/reject', [LeaveApplicationController::class, 'reject'])->name('leave-applications.reject');
        Route::post('leave-applications/{leaveApplication}/revert', [LeaveApplicationController::class, 'revert'])->name('leave-applications.revert');
        Route::post('leave-applications/{leaveApplication}/cancel', [LeaveApplicationController::class, 'cancel'])->name('leave-applications.cancel');
        Route::get('leaves/balance', [LeaveApplicationController::class, 'balance'])->name('leaves.balance');
        Route::get('leaves/calendar', [LeaveApplicationController::class, 'calendar'])->name('leaves.calendar');
        Route::resource('leave-applications', LeaveApplicationController::class)
            ->parameters(['leave-applications' => 'leaveApplication']);

        //notices
         Route::resource('notices', NoticeController::class);

        // Route::get('employees/{employee}', [EmployeeProfileController::class, 'index'])->name('employee.show');
        // Route::get('setting', [SettingController::class, 'index'])
        //     ->middleware('permission:setting.view')
        //     ->name('setting');

        //company settings
         Route::get('setting', [SettingController::class, 'index'])->name('setting');
         Route::get('setting/update', [SettingController::class, 'update'])->name('setting-update');
    });
