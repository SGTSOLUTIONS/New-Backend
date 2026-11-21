<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeManagementController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1. DISPLAY ALL EMPLOYEES
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = Employee::with('user');

        // Search employee details
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {

                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");

                    });

            });
        }

        // Filter by department
        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        // Filter by employment status
        if ($request->filled('status')) {
            $query->where('employment_status', $request->status);
        }

        $employees = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Employees retrieved successfully.',
            'data' => $employees,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 2. CREATE EMPLOYEE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([

            // User information
            'name' => 'required|string|max:255',

            'email' => 'required|email|max:255|unique:users,email',

            'password' => 'required|string|min:8',

            'phone' => 'nullable|string|max:20',

            'address' => 'nullable|string|max:500',

            // Employee information
            'employee_code' => 'required|string|max:30|unique:employees,employee_code',

            'date_of_birth' => 'nullable|date|before:today',

            'gender' => 'nullable|string|max:30',

            'department' => 'nullable|string|max:100',

            'designation' => 'nullable|string|max:100',

            'joining_date' => 'nullable|date',

            // Emergency contact information
            'emergency_contact' => 'nullable|string|max:20',

            'emergency_contact_name' => 'nullable|string|max:255',

            'emergency_contact_relationship' => 'nullable|string|max:100',

            'permanent_address' => 'nullable|string|max:1000',

        ]);

        // Create User and Employee together
        $employee = DB::transaction(function () use ($validated) {

            // Create login account
            $user = User::create([

                'name' => $validated['name'],

                'email' => $validated['email'],

                // User model's hashed cast hashes this password
                'password' => $validated['password'],

                'phone' => $validated['phone'] ?? null,

                'address' => $validated['address'] ?? null,

                // Default empty profile
                'profile' => '',

                // Only Admin-created employee accounts
                'role' => 'employee',

            ]);

            // Create employee profile
            $employee = Employee::create([

                'user_id' => $user->id,

                'employee_code' => $validated['employee_code'],

                'date_of_birth' => $validated['date_of_birth'] ?? null,

                'gender' => $validated['gender'] ?? null,

                'department' => $validated['department'] ?? null,

                'designation' => $validated['designation'] ?? null,

                'joining_date' => $validated['joining_date'] ?? null,

                'employment_status' => 'active',

                // Emergency contact
                'emergency_contact' => $validated['emergency_contact'] ?? null,

                'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,

                'emergency_contact_relationship' => $validated['emergency_contact_relationship'] ?? null,

                'permanent_address' => $validated['permanent_address'] ?? null,

            ]);

            return $employee;
        });

        return response()->json([

            'success' => true,

            'message' => 'Employee created successfully.',

            'data' => $employee->load('user'),

        ], 201);
    }


    /*
    |--------------------------------------------------------------------------
    | 3. DISPLAY SINGLE EMPLOYEE
    |--------------------------------------------------------------------------
    */

    public function show(Employee $employee)
    {
        $employee->load([
            'user',
            'salaries',
        ]);

        return response()->json([

            'success' => true,

            'data' => $employee,

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 4. UPDATE EMPLOYEE
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([

            // User details
            'name' => 'sometimes|required|string|max:255',

            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],

            'phone' => 'sometimes|nullable|string|max:20',

            'address' => 'sometimes|nullable|string|max:500',

            // Employee details
            'date_of_birth' => 'sometimes|nullable|date|before:today',

            'gender' => 'sometimes|nullable|string|max:30',

            'department' => 'sometimes|nullable|string|max:100',

            'designation' => 'sometimes|nullable|string|max:100',

            'joining_date' => 'sometimes|nullable|date',

            'employment_status' => 'sometimes|required|in:active,inactive,resigned',

            // Emergency contact information
            'emergency_contact' => 'sometimes|nullable|string|max:20',

            'emergency_contact_name' => 'sometimes|nullable|string|max:255',

            'emergency_contact_relationship' => 'sometimes|nullable|string|max:100',

            'permanent_address' => 'sometimes|nullable|string|max:1000',

        ]);

        DB::transaction(function () use ($validated, $employee) {

            // Update existing user information
            $userFields = array_intersect_key(

                $validated,

                array_flip([
                    'name',
                    'email',
                    'phone',
                    'address',
                ])

            );

            if (!empty($userFields)) {
                $employee->user()->update($userFields);
            }

            // Update employee information
            $employeeFields = array_intersect_key(

                $validated,

                array_flip([
                    'date_of_birth',
                    'gender',
                    'department',
                    'designation',
                    'joining_date',
                    'employment_status',
                    'emergency_contact',
                    'emergency_contact_name',
                    'emergency_contact_relationship',
                    'permanent_address',
                ])

            );

            if (!empty($employeeFields)) {
                $employee->update($employeeFields);
            }

        });

        return response()->json([

            'success' => true,

            'message' => 'Employee updated successfully.',

            'data' => $employee->fresh()->load('user'),

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 5. EMPLOYEE STATISTICS
    |--------------------------------------------------------------------------
    */

    public function statistics()
    {
        return response()->json([

            'success' => true,

            'data' => [

                'total_employees' => Employee::count(),

                'active_employees' => Employee::where(
                    'employment_status',
                    'active'
                )->count(),

                'inactive_employees' => Employee::where(
                    'employment_status',
                    'inactive'
                )->count(),

                'resigned_employees' => Employee::where(
                    'employment_status',
                    'resigned'
                )->count(),

            ],

        ]);
    }
}
