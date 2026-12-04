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
        $user = $request->user();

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

                // Account information
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,

                // Employee information
                'employee_code' => $employee->employee_code,
                'date_of_birth' => $employee->date_of_birth?->format('Y-m-d'),
                'gender' => $employee->gender,
                'department' => $employee->department,
                'designation' => $employee->designation,
                'joining_date' => $employee->joining_date?->format('Y-m-d'),
                'employment_status' => $employee->employment_status,

                // Statutory & Bank Information (ADDED)
                'uan_number' => $employee->uan_number,
                'esi_number' => $employee->esi_number,
                'bank_name' => $employee->bank_name,
                'account_number' => $employee->account_number,

                // Emergency contact information
                'emergency_contact' => $employee->emergency_contact,
                'emergency_contact_name' => $employee->emergency_contact_name,
                'emergency_contact_relationship' => $employee->emergency_contact_relationship,

                // Address
                'permanent_address' => $employee->permanent_address,
            ],
        ]);
    }
}
