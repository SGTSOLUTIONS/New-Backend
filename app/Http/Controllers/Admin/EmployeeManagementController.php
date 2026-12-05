<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Employee;
use App\Models\ActivityLog; // <-- ADDED FOR LOGGING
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

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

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

            // Payroll & Bank Information
            'uan_number' => 'nullable|string|max:20',
            'esi_number' => 'nullable|string|max:20',
            'bank_name' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:30',

            // Emergency contact information
            'emergency_contact' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_relationship' => 'nullable|string|max:100',
            'permanent_address' => 'nullable|string|max:1000',
        ]);

        $employee = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'profile' => '',
                'role' => 'employee',
            ]);

            $employee = Employee::create([
                'user_id' => $user->id,
                'employee_code' => $validated['employee_code'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'department' => $validated['department'] ?? null,
                'designation' => $validated['designation'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'employment_status' => 'active',

                // New Payroll fields
                'uan_number' => $validated['uan_number'] ?? null,
                'esi_number' => $validated['esi_number'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'account_number' => $validated['account_number'] ?? null,

                'emergency_contact' => $validated['emergency_contact'] ?? null,
                'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
                'emergency_contact_relationship' => $validated['emergency_contact_relationship'] ?? null,
                'permanent_address' => $validated['permanent_address'] ?? null,
            ]);

            return $employee->load('user');
        });

        // ==========================================
        // LOG THE ACTIVITY (NEW)
        // ==========================================
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'Created Employee',
            'description' => "Added new employee: {$employee->user->name} ({$employee->employee_code}).",
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Employee created successfully.',
            'data' => $employee,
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
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
            'password' => 'sometimes|nullable|string|min:8',
            'phone' => 'sometimes|nullable|string|max:20',
            'address' => 'sometimes|nullable|string|max:500',

            // Employee details
            'date_of_birth' => 'sometimes|nullable|date|before:today',
            'gender' => 'sometimes|nullable|string|max:30',
            'department' => 'sometimes|nullable|string|max:100',
            'designation' => 'sometimes|nullable|string|max:100',
            'joining_date' => 'sometimes|nullable|date',
            'employment_status' => 'sometimes|required|in:active,inactive,resigned',

            // Payroll & Bank Information
            'uan_number' => 'sometimes|nullable|string|max:20',
            'esi_number' => 'sometimes|nullable|string|max:20',
            'bank_name' => 'sometimes|nullable|string|max:100',
            'account_number' => 'sometimes|nullable|string|max:30',

            // Emergency contact information
            'emergency_contact' => 'sometimes|nullable|string|max:20',
            'emergency_contact_name' => 'sometimes|nullable|string|max:255',
            'emergency_contact_relationship' => 'sometimes|nullable|string|max:100',
            'permanent_address' => 'sometimes|nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($validated, $employee) {
            // Include password in the array_flip list
            $userFields = array_intersect_key(
                $validated,
                array_flip(['name', 'email', 'phone', 'address', 'password'])
            );

            if (!empty($userFields)) {
                // If the password is present but empty/null, remove it so we don't overwrite the existing password
                if (isset($userFields['password']) && empty($userFields['password'])) {
                    unset($userFields['password']);
                }

                $employee->user->update($userFields);
            }

            $employeeFields = array_intersect_key(
                $validated,
                array_flip([
                    'date_of_birth',
                    'gender',
                    'department',
                    'designation',
                    'joining_date',
                    'employment_status',
                    'uan_number',
                    'esi_number',
                    'bank_name',
                    'account_number',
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

        $updatedEmployee = $employee->fresh()->load('user');

        // ==========================================
        // LOG THE ACTIVITY (NEW)
        // ==========================================
        $actionText = "Updated Employee";
        if (isset($validated['password']) && !empty($validated['password'])) {
            $actionText = "Changed Employee Password";
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $actionText,
            'description' => "Updated profile for employee: {$updatedEmployee->user->name}.",
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Employee updated successfully.',
            'data' => $updatedEmployee,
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
                'active_employees' => Employee::where('employment_status', 'active')->count(),
                'inactive_employees' => Employee::where('employment_status', 'inactive')->count(),
                'resigned_employees' => Employee::where('employment_status', 'resigned')->count(),
            ],
        ]);
    }
}
