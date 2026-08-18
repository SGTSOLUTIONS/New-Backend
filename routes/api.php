<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', function (Request $request) {

    $email = $request->email;
    $password = $request->password;

    if ($email === 'admin@gmail.com' && $password === '123456') {

        return response()->json([
            'success' => true,
            'message' => 'Login successful',

            'user' => [
                'id' => 1,
                'name' => 'Admin',
                'email' => $email,
            ],

            'token' => 'demo-token',
        ], 200);
    }

    return response()->json([
        'success' => false,
        'message' => 'Invalid email or password',
    ], 401);
});