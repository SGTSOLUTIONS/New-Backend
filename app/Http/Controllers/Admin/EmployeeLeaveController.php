<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class EmployeeLeaveController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1. DISPLAY ALL LEAVE RECORDS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = EmployeeLeave::with([
            'employee.user',
            'enteredBy'
        ]);

        // Filter by employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by leave status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by leave type
        if ($request->filled('leave_type')) {
            $query->where('leave_type', $request->leave_type);
        }

        // Filter by month
        if ($request->filled('month')) {
            $query->whereMonth('from_date', $request->month);
        }

        // Filter by year
        if ($request->filled('year')) {
            $query->whereYear('from_date', $request->year);
        }

        $leaves = $query
            ->orderByDesc('from_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Leave records retrieved successfully.',
            'data' => $leaves,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 2. CREATE EMPLOYEE LEAVE RECORD
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([

            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'leave_type' => 'required|string|max:50',

            'from_date' => 'required|date',

            'to_date' => 'required|date|after_or_equal:from_date',

            'status' => [
                'required',
                Rule::in([
                    'pending',
                    'approved',
                    'rejected',
                ]),
            ],

            'remarks' => 'nullable|string|max:1000',

        ]);

        // Check employee is active
        $employee = Employee::where('id', $validated['employee_id'])
            ->where('employment_status', 'active')
            ->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found or is not active.',
            ], 422);
        }

        // Calculate inclusive calendar days
        $totalDays = Carbon::parse($validated['from_date'])
            ->diffInDays(Carbon::parse($validated['to_date'])) + 1;

        $leave = EmployeeLeave::create([

            'employee_id' => $validated['employee_id'],

            'leave_type' => $validated['leave_type'],

            'from_date' => $validated['from_date'],

            'to_date' => $validated['to_date'],

            'total_days' => $totalDays,

            'status' => $validated['status'],

            'remarks' => $validated['remarks'] ?? null,

            'entered_by' => $request->user()->id,

        ]);

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record created successfully.',
            'data' => $leave->load([
                'employee.user',
                'enteredBy',
            ]),
        ], 201);
    }


    /*
    |--------------------------------------------------------------------------
    | 3. DISPLAY SINGLE LEAVE RECORD
    |--------------------------------------------------------------------------
    */

    public function show(EmployeeLeave $leave)
    {
        $leave->load([
            'employee.user',
            'enteredBy',
        ]);

        return response()->json([
            'success' => true,
            'data' => $leave,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 4. UPDATE EMPLOYEE LEAVE RECORD
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, EmployeeLeave $leave)
    {
        $validated = $request->validate([

            'leave_type' => 'sometimes|required|string|max:50',

            'from_date' => 'sometimes|required|date',

            'to_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'status' => [
                'sometimes',
                'required',
                Rule::in([
                    'pending',
                    'approved',
                    'rejected',
                ]),
            ],

            'remarks' => 'sometimes|nullable|string|max:1000',

        ]);

        // Use existing dates when only one date is updated
        $fromDate = $validated['from_date'] ?? $leave->from_date;

        $toDate = $validated['to_date'] ?? $leave->to_date;

        // Ensure ending date is not before starting date
        if (
            Carbon::parse($toDate)->lt(Carbon::parse($fromDate))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'To date must be on or after From date.',
            ], 422);
        }

        // Recalculate total days
        $totalDays = Carbon::parse($fromDate)
            ->diffInDays(Carbon::parse($toDate)) + 1;

        $leave->update(array_merge(
            $validated,
            [
                'total_days' => $totalDays,
                'entered_by' => $request->user()->id,
            ]
        ));

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record updated successfully.',
            'data' => $leave->fresh()->load([
                'employee.user',
                'enteredBy',
            ]),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 5. DELETE LEAVE RECORD
    |--------------------------------------------------------------------------
    */

    public function destroy(EmployeeLeave $leave)
    {
        $leave->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record deleted successfully.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 6. LEAVE STATISTICS
    |--------------------------------------------------------------------------
    */

    public function statistics(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:2100',
        ]);

        $month = $validated['month'] ?? now()->month;

        $year = $validated['year'] ?? now()->year;

        $query = EmployeeLeave::whereMonth('from_date', $month)
            ->whereYear('from_date', $year);

        return response()->json([
            'success' => true,

            'data' => [
                'month' => $month,

                'year' => $year,

                'total_records' => (clone $query)->count(),

                'total_leave_days' => (clone $query)
                    ->where('status', 'approved')
                    ->sum('total_days'),

                'pending' => (clone $query)
                    ->where('status', 'pending')
                    ->count(),

                'approved' => (clone $query)
                    ->where('status', 'approved')
                    ->count(),

                'rejected' => (clone $query)
                    ->where('status', 'rejected')
                    ->count(),
            ],
        ]);
    }
}

