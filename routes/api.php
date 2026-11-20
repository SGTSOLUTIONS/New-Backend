<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectIncomeController;
use App\Http\Controllers\ProjectExpenseController;

use App\Http\Controllers\Admin\EmployeeManagementController;
use App\Http\Controllers\Admin\EmployeeAttendanceController;
use App\Http\Controllers\Admin\EmployeeLeaveController;
use App\Http\Controllers\Admin\EmployeePayslipController;

use App\Http\Controllers\Employee\EmployeeDashboardController;
use App\Http\Controllers\Employee\EmployeePayslipDownloadController;


// ======================================================
// AUTHENTICATION ROUTES
// ======================================================

// Login
Route::post('/login', [AuthController::class, 'login'])
    ->name('login');

// Logout - Sanctum Authentication Required
Route::middleware('auth:sanctum')->post(
    '/logout',
    [AuthController::class, 'logout']
);

// Public registration disabled.
// Employee accounts are created by Admin.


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
// ======================================================

Route::middleware(['auth:sanctum', 'role:leader,admin'])
    ->prefix('admin')
    ->group(function () {

        // EMPLOYEE MANAGEMENT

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

        Route::get(
            '/employees/{employee}',
            [EmployeeManagementController::class, 'show']
        );

        Route::put(
            '/employees/{employee}',
            [EmployeeManagementController::class, 'update']
        );


        // EMPLOYEE ATTENDANCE MANAGEMENT

        Route::get(
            '/attendance/statistics',
            [EmployeeAttendanceController::class, 'statistics']
        );

        Route::apiResource(
            'attendance',
            EmployeeAttendanceController::class
        );


        // EMPLOYEE LEAVE MANAGEMENT

        Route::get(
            '/leaves/statistics',
            [EmployeeLeaveController::class, 'statistics']
        );

        Route::apiResource(
            'leaves',
            EmployeeLeaveController::class
        );


        // EMPLOYEE PAYSLIP MANAGEMENT

        Route::get(
            '/payslips/statistics',
            [EmployeePayslipController::class, 'statistics']
        );

        Route::apiResource(
            'payslips',
            EmployeePayslipController::class
        );

    });


// ======================================================
// EMPLOYEE DASHBOARD ROUTES
// ======================================================

Route::middleware(['auth:sanctum', 'role:employee'])
    ->prefix('employee')
    ->group(function () {

        // Employee Dashboard
        Route::get(
            '/dashboard',
            [EmployeeDashboardController::class, 'index']
        );

        // Secure Payslip Download
        Route::get(
            '/payslips/{payslip}/download',
            [EmployeePayslipDownloadController::class, 'download']
        );

    });
