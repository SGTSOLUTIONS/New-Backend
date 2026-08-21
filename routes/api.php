<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/register', [AuthController::class, 'register'])->name('register');

// Project Routes
Route::post('/projects', [ProjectController::class, 'projectStore'])->name('project.store');
Route::get('/projects', [ProjectController::class, 'projectIndex'])->name('projects.index');
Route::get('/projects/{id}', [ProjectController::class, 'projectShow'])->name('project.show');
Route::put('/projects/{id}', [ProjectController::class, 'projectUpdate'])->name('project.update');
Route::delete('/projects/{id}', [ProjectController::class, 'projectDestroy'])->name('project.destroy');
