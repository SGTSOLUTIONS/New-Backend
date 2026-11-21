<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EmployeeProfileController extends Controller
{
    /**
     * Get authenticated employee profile.
     */
    public function index(Request $request)
    {
        // Get authenticated user
        $user = $request->user();

        // Retrieve linked employee profile
        $employee = $user->employee()->with('user')->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee profile not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Employee profile retrieved successfully.',

            'data' => [
                'id' => $employee->id,
                'user_id' => $employee->user_id,

                // Employee account details
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'profile' => $user->profile,
                'address' => $user->address,

                // Employee details
                'employee_code' => $employee->employee_code,
                'date_of_birth' => $employee->date_of_birth?->format('Y-m-d'),
                'gender' => $employee->gender,
                'department' => $employee->department,
                'designation' => $employee->designation,
                'joining_date' => $employee->joining_date?->format('Y-m-d'),
                'employment_status' => $employee->employment_status,

                // Emergency contact
                'emergency_contact' => $employee->emergency_contact,
                'emergency_contact_name' => $employee->emergency_contact_name,

                // Address
                'permanent_address' => $employee->permanent_address,
            ],
        ]);
    }
}
