<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/register', [AuthController::class, 'register'])->name('register');

Route::post('/projects', [ProjectController::class, 'projectStore']);
Route::get('/projects', [ProjectController::class, 'projectIndex']);
Route::get('/projects/{id}', [ProjectController::class, 'projectShow']);
Route::put('/projects/{id}', [ProjectController::class, 'projectUpdate']);
Route::delete('/projects/{id}', [ProjectController::class, 'projectDestroy']);
