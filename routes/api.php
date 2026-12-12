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

Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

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
    Route::put('/admin/settings', [AuthController::class, 'updatePreferences']);
});


// ======================================================
// PROJECT ROUTES (NOW SECURED FOR BOSS & ADMIN)
// ======================================================

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/projects', [ProjectController::class, 'projectStore']);
    Route::get('/projects', [ProjectController::class, 'projectIndex']);
    Route::get('/projects/{id}', [ProjectController::class, 'projectShow']);
    Route::put('/projects/{id}', [ProjectController::class, 'projectUpdate']);
    Route::delete('/projects/{id}', [ProjectController::class, 'projectDestroy']);
});


// ======================================================
// PROJECT INCOME ROUTES
// ======================================================

Route::middleware('auth:sanctum')->prefix('projects/{projectId}/incomes')->group(function () {
    Route::get('/', [ProjectIncomeController::class, 'index']);
    Route::post('/', [ProjectIncomeController::class, 'store']);
    Route::get('/{incomeId}', [ProjectIncomeController::class, 'show']);
    Route::put('/{incomeId}', [ProjectIncomeController::class, 'update']);
    Route::delete('/{incomeId}', [ProjectIncomeController::class, 'destroy']);
});


// ======================================================
// PROJECT EXPENSE ROUTES
// ======================================================

Route::middleware('auth:sanctum')->prefix('projects/{projectId}/expenses')->group(function () {
    Route::get('/', [ProjectExpenseController::class, 'index']);
    Route::post('/', [ProjectExpenseController::class, 'store']);
    Route::get('/{expenseId}', [ProjectExpenseController::class, 'show']);
    Route::put('/{expenseId}', [ProjectExpenseController::class, 'update']);
    Route::delete('/{expenseId}', [ProjectExpenseController::class, 'destroy']);
    Route::get('/categories', [ProjectExpenseController::class, 'categories']);
});


// ======================================================
// ADMIN ROUTES
// ======================================================

Route::middleware(['auth:sanctum', 'role:leader,admin,boss'])
    ->prefix('admin')
    ->group(function () {

        // ✅ NEW: Admin Dashboard Stats
        Route::get('/dashboard-stats', function () {
            return response()->json([
                'success' => true,
                'data' => [
                    'totalProjects' => \App\Models\Project::count(),
                    'activeProjects' => \App\Models\Project::whereIn('status', ['In Progress', 'Pending'])->count(),
                    'completedProjects' => \App\Models\Project::where('status', 'Completed')->count(),
                    'pendingProjects' => \App\Models\Project::where('status', 'Pending')->count(),
                    'onHoldProjects' => \App\Models\Project::where('status', 'On Hold')->count(),
                ]
            ]);
        });

        // Activity Logs
        Route::get('/activity-logs', function (Request $request) {
            $query = \App\Models\ActivityLog::with('user')->orderBy('created_at', 'desc');
            if ($request->filled('date')) {
                $query->whereDate('created_at', $request->date);
            } else {
                if ($request->filled('month')) $query->whereMonth('created_at', $request->month);
                if ($request->filled('year')) $query->whereYear('created_at', $request->year);
            }
            $logs = $query->take(100)->get();
            return response()->json(['success' => true, 'data' => $logs]);
        });

        // Employee Management
        Route::get('/employees/statistics', [EmployeeManagementController::class, 'statistics']);
        Route::get('/employees', [EmployeeManagementController::class, 'index']);
        Route::post('/employees', [EmployeeManagementController::class, 'store']);

        // ADMIN EMPLOYEE SALARY ROUTES
        Route::get('/employees/{employee}/salary', [AdminEmployeeSalaryController::class, 'show']);
        Route::post('/employees/{employee}/salary', [AdminEmployeeSalaryController::class, 'store']);
        Route::put('/employees/{employee}/salary/{salary}', [AdminEmployeeSalaryController::class, 'update']);
        Route::patch('/employees/{employee}/salary/{salary}/end', [AdminEmployeeSalaryController::class, 'end']);
        Route::delete('/employees/{employee}/salary/{salary}', [AdminEmployeeSalaryController::class, 'destroy']);

        Route::get('/employees/{employee}', [EmployeeManagementController::class, 'show']);
        Route::put('/employees/{employee}', [EmployeeManagementController::class, 'update']);

        // Attendance
        Route::get('/attendance/statistics', [AdminEmployeeAttendanceController::class, 'statistics']);
        Route::apiResource('attendance', AdminEmployeeAttendanceController::class);

        // Leaves
        Route::get('/leaves/statistics', [AdminEmployeeLeaveController::class, 'statistics']);
        Route::apiResource('leaves', AdminEmployeeLeaveController::class);

        // Payslips
        Route::get('/payslips/statistics', [AdminEmployeePayslipController::class, 'statistics']);
        Route::post('/payslips/generate', [AdminEmployeePayslipController::class, 'generate']);
        Route::get('/payslips/{payslip}/download', [AdminEmployeePayslipController::class, 'download']);
        Route::apiResource('payslips', AdminEmployeePayslipController::class);

        // Holidays
        Route::get('/holidays', [AdminHolidayController::class, 'index']);
        Route::post('/holidays', [AdminHolidayController::class, 'store']);
        Route::get('/holidays/{id}', [AdminHolidayController::class, 'show']);
        Route::put('/holidays/{id}', [AdminHolidayController::class, 'update']);
        Route::delete('/holidays/{id}', [AdminHolidayController::class, 'destroy']);

        // Documents
        Route::get('/documents', [AdminEmployeeDocumentController::class, 'index']);
        Route::post('/documents', [AdminEmployeeDocumentController::class, 'store']);
        Route::get('/documents/{document}/download', [AdminEmployeeDocumentController::class, 'download']);
        Route::delete('/documents/{document}', [AdminEmployeeDocumentController::class, 'destroy']);

    });


// ======================================================
// EMPLOYEE ROUTES
// ======================================================

Route::middleware(['auth:sanctum', 'role:employee'])
    ->prefix('employee')
    ->group(function () {

        Route::get('/dashboard', [EmployeeDashboardController::class, 'index']);
        Route::get('/profile', [EmployeeProfileController::class, 'index']);
        Route::get('/attendance', [EmployeeAttendanceController::class, 'index']);
        Route::get('/leaves', [EmployeeLeaveController::class, 'index']);
        Route::post('/leaves', [EmployeeLeaveController::class, 'store']);
        Route::get('/holidays', [EmployeeHolidayController::class, 'index']);
        Route::get('/salary', [EmployeeSalaryController::class, 'index']);
        Route::get('/payslips', [EmployeePayslipController::class, 'index']);
        Route::get('/payslips/{payslip}/download', [EmployeePayslipDownloadController::class, 'download']);
        Route::get('/documents', [EmployeeDocumentController::class, 'index']);
        Route::get('/documents/{document}/download', [EmployeeDocumentController::class, 'download']);

        // Notifications
        Route::get('/notifications', function (Request $request) {
            $notifications = $request->user()->notifications()->orderBy('created_at', 'desc')->take(10)->get();
            return response()->json(['success' => true, 'data' => $notifications]);
        });

        Route::post('/notifications/mark-read', function (Request $request) {
            $request->user()->notifications()->where('is_read', false)->update(['is_read' => true]);
            return response()->json(['success' => true]);
        });

        // Employee Announcements (Fetch all)
        Route::get('/announcements', function () {
            return response()->json([
                'success' => true,
                'data' => \App\Models\Announcement::with('user')->latest()->get()
            ]);
        });

    });


// ======================================================
// BOSS ROUTES
// ======================================================

Route::middleware(['auth:sanctum', 'role:boss,leader,admin'])
    ->prefix('boss')
    ->group(function () {

        // Dashboard Stats
        Route::get('/dashboard-stats', function () {

            // Counts based on your exact React/DB status text
            $activeProjects = \App\Models\Project::whereIn('status', ['Pending', 'In Progress'])->count();
            $totalTasks = 0; // Update this if you add a tasks table later
            $teamMembers = \App\Models\User::where('role', 'employee')->count();

            // Financials
            $totalRevenue = \App\Models\Project::sum('total_income') ?? 0;
            $totalExpenses = \App\Models\Project::sum('total_expense') ?? 0;
            $profit = $totalRevenue - $totalExpenses;

            // Project Statuses
            $completed = \App\Models\Project::where('status', 'Completed')->count();
            $inProgress = \App\Models\Project::where('status', 'In Progress')->count();
            $pending = \App\Models\Project::where('status', 'Pending')->count();
            $totalProjects = \App\Models\Project::count();

            return response()->json([
                'success' => true,
                'data' => [
                    'activeProjects' => $activeProjects,
                    'totalTasks' => $totalTasks,
                    'teamMembers' => $teamMembers,
                    'revenue' => (float) $totalRevenue,
                    'expenses' => (float) $totalExpenses,
                    'profit' => (float) $profit,
                    'totalProjects' => $totalProjects,
                    'projectStatus' => [
                        'completed' => $completed,
                        'in_progress' => $inProgress,
                        'pending' => $pending
                    ]
                ]
            ]);
        });

        // Boss Announcements (View)
        Route::get('/announcements', function () {
            return response()->json([
                'success' => true,
                'data' => \App\Models\Announcement::with('user')->latest()->get()
            ]);
        });

        // Boss Announcements (Create)
        Route::post('/announcements', function (Request $request) {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'message' => 'required|string',
                'priority' => 'nullable|in:normal,high,urgent',
            ]);

            $announcement = \App\Models\Announcement::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'message' => $validated['message'],
                'priority' => $validated['priority'] ?? 'normal',
            ]);

            // Notify all employees
            $employees = \App\Models\User::where('role', 'employee')->get();
            foreach ($employees as $emp) {
                \App\Models\Notification::create([
                    'user_id' => $emp->id,
                    'title' => 'New Announcement: ' . $validated['title'],
                    'message' => $validated['message'],
                    'url' => '/employee/dashboard',
                    'is_read' => false,
                ]);
            }

            return response()->json(['success' => true, 'data' => $announcement]);
        });

    });
