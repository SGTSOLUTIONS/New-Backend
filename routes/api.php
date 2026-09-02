<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectIncomeController;
use App\Http\Controllers\ProjectExpenseController;

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/register', [AuthController::class, 'register'])->name('register');

Route::post('/projects', [ProjectController::class, 'projectStore']);
Route::get('/projects', [ProjectController::class, 'projectIndex']);
Route::get('/projects/{id}', [ProjectController::class, 'projectShow']);
Route::put('/projects/{id}', [ProjectController::class, 'projectUpdate']);
Route::delete('/projects/{id}', [ProjectController::class, 'projectDestroy']);



// Project Income Routes
Route::prefix('projects/{projectId}/incomes')->group(function () {
    Route::get('/', [ProjectIncomeController::class, 'index']);
    Route::post('/', [ProjectIncomeController::class, 'store']);
    Route::get('/{incomeId}', [ProjectIncomeController::class, 'show']);
    Route::put('/{incomeId}', [ProjectIncomeController::class, 'update']);
    Route::delete('/{incomeId}', [ProjectIncomeController::class, 'destroy']);
});

// Project Expense Routes
Route::prefix('projects/{projectId}/expenses')->group(function () {
    Route::get('/', [ProjectExpenseController::class, 'index']);
    Route::post('/', [ProjectExpenseController::class, 'store']);
    Route::get('/{expenseId}', [ProjectExpenseController::class, 'show']);
    Route::put('/{expenseId}', [ProjectExpenseController::class, 'update']);
    Route::delete('/{expenseId}', [ProjectExpenseController::class, 'destroy']);
    Route::get('/categories', [ProjectExpenseController::class, 'categories']);
});
