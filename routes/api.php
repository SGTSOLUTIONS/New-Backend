<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;


Route::post('/login', [AuthController ::class, 'login'])
    ->name('login');
Route::post('/register', [AuthController ::class, 'register'])
    ->name('register');


Route::post('/projects', [ProjectController ::class, 'projectStore'])
    ->name('project');

