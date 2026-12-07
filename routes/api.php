<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectIncomeController;
use App\Http\Controllers\ProjectExpenseController;

// Admin Controllers
use App\Http\Controllers\Admin\EmployeeManagementController;
use App\Http\Controllers\Admin\EmployeeAttendanceController as AdminEmployeeAttendanceController;
use App\Http\Controllers\Admin\EmployeeLeaveController as AdminEmployeeLeaveController;
use App\Http\Controllers\Admin\EmployeePayslipController as AdminEmployeePayslipController;
use App\Http\Controllers\Admin\AdminHolidayController;
use App\Http\Controllers\Admin\EmployeeDocumentController as AdminEmployeeDocumentController;
use App\Http\Controllers\Admin\EmployeeSalaryController as AdminEmployeeSalaryController;

// Employee Controllers
use App\Http\Controllers\Employee\EmployeeDashboardController;
use App\Http\Controllers\Employee\EmployeeProfileController;
use App\Http\Controllers\Employee\EmployeeAttendanceController;
use App\Http\Controllers\Employee\EmployeeLeaveController;
use App\Http\Controllers\Employee\EmployeeHolidayController;
use App\Http\Controllers\Employee\EmployeeSalaryController;
use App\Http\Controllers\Employee\EmployeePayslipController;
use App\Http\Controllers\Employee\EmployeePayslipDownloadController;
use App\Http\Controllers\Employee\EmployeeDocumentController;


// ======================================================
// AUTHENTICATION ROUTES
// ======================================================

Route::post('/login', [AuthController::class, 'login'])
    ->name('login');

Route::middleware('auth:sanctum')->post(
    '/logout',
    [AuthController::class, 'logout']
);

// ======================================================
// ADMIN PROFILE ROUTES
// ======================================================

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return response()->json([
        'success' => true,
        'data' => $request->user()
    ]);
});

Route::middleware(['auth:sanctum', 'role:leader,admin'])->group(function () {
    Route::put('/admin/profile', [AuthController::class, 'updateProfile']);

    // NEW: Update preferences route
    Route::put('/admin/settings', [AuthController::class, 'updatePreferences']);
});


// ======================================================
// PROJECT ROUTES
// ======================================================

Route::post('/projects', [ProjectController::class, 'projectStore']);
Route::get('/projects', [ProjectController::class, 'projectIndex']);
Route::get('/projects/{id}', [ProjectController::class, 'projectShow']);
Route::put('/projects/{id}', [ProjectController::class, 'projectUpdate']);
Route::delete('/projects/{id}', [ProjectController::class, 'projectDestroy']);


// ======================================================
// PROJECT INCOME ROUTES
// ======================================================

Route::prefix('projects/{projectId}/incomes')->group(function () {

    Route::get('/', [ProjectIncomeController::class, 'index']);
    Route::post('/', [ProjectIncomeController::class, 'store']);
    Route::get('/{incomeId}', [ProjectIncomeController::class, 'show']);
    Route::put('/{incomeId}', [ProjectIncomeController::class, 'update']);
    Route::delete('/{incomeId}', [ProjectIncomeController::class, 'destroy']);

});


// ======================================================
// PROJECT EXPENSE ROUTES
// ======================================================

Route::prefix('projects/{projectId}/expenses')->group(function () {

    Route::get('/', [ProjectExpenseController::class, 'index']);
    Route::post('/', [ProjectExpenseController::class, 'store']);
    Route::get('/{expenseId}', [ProjectExpenseController::class, 'show']);
    Route::put('/{expenseId}', [ProjectExpenseController::class, 'update']);
    Route::delete('/{expenseId}', [ProjectExpenseController::class, 'destroy']);
    Route::get('/categories', [ProjectExpenseController::class, 'categories']);

});


// ======================================================
// ADMIN ROUTES
// Roles: leader, admin
// ======================================================

Route::middleware(['auth:sanctum', 'role:leader,admin'])
    ->prefix('admin')
    ->group(function () {

        // ==========================================
        // ACTIVITY LOGS
        // ==========================================
        Route::get('/activity-logs', function (Request $request) {
            $query = \App\Models\ActivityLog::with('user')
                ->orderBy('created_at', 'desc');

            if ($request->filled('date')) {
                $query->whereDate('created_at', $request->date);
            } else {
                if ($request->filled('month')) {
                    $query->whereMonth('created_at', $request->month);
                }
                if ($request->filled('year')) {
                    $query->whereYear('created_at', $request->year);
                }
            }

            $logs = $query->take(100)->get();

            return response()->json(['success' => true, 'data' => $logs]);
        });


        // ==========================================
        // EMPLOYEE MANAGEMENT
        // ==========================================

        Route::get(
            '/employees/statistics',
            [EmployeeManagementController::class, 'statistics']
        );

        Route::get(
            '/employees',
            [EmployeeManagementController::class, 'index']
        );

        Route::post(
            '/employees',
            [EmployeeManagementController::class, 'store']
        );

        // ADMIN EMPLOYEE SALARY ROUTES

        Route::get(
            '/employees/{employee}/salary',
            [AdminEmployeeSalaryController::class, 'show']
        );

        Route::post(
            '/employees/{employee}/salary',
            [AdminEmployeeSalaryController::class, 'store']
        );

        Route::put(
            '/employees/{employee}/salary/{salary}',
            [AdminEmployeeSalaryController::class, 'update']
        );

        Route::patch(
            '/employees/{employee}/salary/{salary}/end',
            [AdminEmployeeSalaryController::class, 'end']
        );

        Route::get(
            '/employees/{employee}',
            [EmployeeManagementController::class, 'show']
        );

        Route::put(
            '/employees/{employee}',
            [EmployeeManagementController::class, 'update']
        );


        // ==========================================
        // ADMIN ATTENDANCE
        // ==========================================

        Route::get(
            '/attendance/statistics',
            [AdminEmployeeAttendanceController::class, 'statistics']
        );

        Route::apiResource(
            'attendance',
            AdminEmployeeAttendanceController::class
        );


        // ==========================================
        // ADMIN LEAVE MANAGEMENT
        // ==========================================

        Route::get(
            '/leaves/statistics',
            [AdminEmployeeLeaveController::class, 'statistics']
        );

        Route::apiResource(
            'leaves',
            AdminEmployeeLeaveController::class
        );


        // ==========================================
        // ADMIN PAYSLIP MANAGEMENT
        // ==========================================

        Route::get(
            '/payslips/statistics',
            [AdminEmployeePayslipController::class, 'statistics']
        );

        Route::post(
            '/payslips/generate',
            [AdminEmployeePayslipController::class, 'generate']
        );

        Route::get(
            '/payslips/{payslip}/download',
            [AdminEmployeePayslipController::class, 'download']
        );

        Route::apiResource(
            'payslips',
            AdminEmployeePayslipController::class
        );


        // ==========================================
        // ADMIN HOLIDAY MANAGEMENT
        // ==========================================

        Route::get(
            '/holidays',
            [AdminHolidayController::class, 'index']
        );

        Route::post(
            '/holidays',
            [AdminHolidayController::class, 'store']
        );

        Route::get(
            '/holidays/{id}',
            [AdminHolidayController::class, 'show']
        );

        Route::put(
            '/holidays/{id}',
            [AdminHolidayController::class, 'update']
        );

        Route::delete(
            '/holidays/{id}',
            [AdminHolidayController::class, 'destroy']
        );


        // ==========================================
        // ADMIN EMPLOYEE DOCUMENTS
        // ==========================================

        Route::get(
            '/documents',
            [AdminEmployeeDocumentController::class, 'index']
        );

        Route::post(
            '/documents',
            [AdminEmployeeDocumentController::class, 'store']
        );

        Route::get(
            '/documents/{document}/download',
            [AdminEmployeeDocumentController::class, 'download']
        );

        Route::delete(
            '/documents/{document}',
            [AdminEmployeeDocumentController::class, 'destroy']
        );

    });


// ======================================================
// EMPLOYEE ROUTES
// Role: employee
// ======================================================

Route::middleware(['auth:sanctum', 'role:employee'])
    ->prefix('employee')
    ->group(function () {

        // ==========================================
        // EMPLOYEE DASHBOARD
        // ==========================================

        Route::get(
            '/dashboard',
            [EmployeeDashboardController::class, 'index']
        );


        // ==========================================
        // EMPLOYEE PROFILE
        // ==========================================

        Route::get(
            '/profile',
            [EmployeeProfileController::class, 'index']
        );


        // ==========================================
        // EMPLOYEE ATTENDANCE
        // ==========================================

        Route::get(
            '/attendance',
            [EmployeeAttendanceController::class, 'index']
        );


        // ==========================================
        // EMPLOYEE LEAVE
        // ==========================================

        Route::get(
            '/leaves',
            [EmployeeLeaveController::class, 'index']
        );

        Route::post(
            '/leaves',
            [EmployeeLeaveController::class, 'store']
        );


        // ==========================================
        // EMPLOYEE HOLIDAYS
        // ==========================================

        Route::get(
            '/holidays',
            [EmployeeHolidayController::class, 'index']
        );


        // ==========================================
        // EMPLOYEE SALARY
        // ==========================================

        Route::get(
            '/salary',
            [EmployeeSalaryController::class, 'index']
        );


        // ==========================================
        // EMPLOYEE PAYSLIPS
        // ==========================================

        Route::get(
            '/payslips',
            [EmployeePayslipController::class, 'index']
        );

        Route::get(
            '/payslips/{payslip}/download',
            [EmployeePayslipDownloadController::class, 'download']
        );


        // ==========================================
        // EMPLOYEE DOCUMENTS
        // ==========================================

        Route::get(
            '/documents',
            [EmployeeDocumentController::class, 'index']
        );

        Route::get(
            '/documents/{document}/download',
            [EmployeeDocumentController::class, 'download']
        );


        // ==========================================
        // EMPLOYEE NOTIFICATIONS
        // ==========================================

        Route::get('/notifications', function (Request $request) {
            $notifications = $request->user()
                ->notifications()
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get();

            return response()->json(['success' => true, 'data' => $notifications]);
        });

        Route::post('/notifications/mark-read', function (Request $request) {
            $request->user()
                ->notifications()
                ->where('is_read', false)
                ->update(['is_read' => true]);

            return response()->json(['success' => true]);
        });

    });
