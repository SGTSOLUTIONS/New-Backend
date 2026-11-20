<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeAttendanceController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1. DISPLAY ATTENDANCE RECORDS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = EmployeeAttendance::with([
            'employee.user',
            'markedBy'
        ]);

        // Filter by employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by attendance date
        if ($request->filled('date')) {
            $query->whereDate(
                'attendance_date',
                $request->date
            );
        }

        // Filter by month
        if ($request->filled('month')) {
            $query->whereMonth(
                'attendance_date',
                $request->month
            );
        }

        // Filter by year
        if ($request->filled('year')) {
            $query->whereYear(
                'attendance_date',
                $request->year
            );
        }

        // Filter by attendance status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendance = $query
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Attendance records retrieved successfully.',
            'data' => $attendance,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 2. MARK EMPLOYEE ATTENDANCE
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

            'attendance_date' => 'required|date',

            'status' => [
                'required',
                Rule::in([
                    'present',
                    'absent',
                    'half_day',
                    'leave',
                    'holiday',
                ]),
            ],

            'check_in' => 'nullable|date_format:H:i',

            'check_out' => 'nullable|date_format:H:i',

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

        // Validate check-in and check-out
        if (
            !empty($validated['check_in']) &&
            !empty($validated['check_out'])
        ) {
            if ($validated['check_out'] <= $validated['check_in']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Check-out time must be later than check-in time.',
                ], 422);
            }
        }

        // Check duplicate or update existing attendance
        $attendance = EmployeeAttendance::updateOrCreate(

            [
                'employee_id' => $validated['employee_id'],
                'attendance_date' => $validated['attendance_date'],
            ],

            [
                'status' => $validated['status'],

                'check_in' => $validated['check_in'] ?? null,

                'check_out' => $validated['check_out'] ?? null,

                'remarks' => $validated['remarks'] ?? null,

                'marked_by' => $request->user()->id,
            ]

        );

        return response()->json([
            'success' => true,
            'message' => 'Attendance saved successfully.',
            'data' => $attendance->load([
                'employee.user',
                'markedBy',
            ]),
        ], 200);
    }


    /*
    |--------------------------------------------------------------------------
    | 3. DISPLAY SINGLE ATTENDANCE RECORD
    |--------------------------------------------------------------------------
    */

    public function show(EmployeeAttendance $attendance)
    {
        $attendance->load([
            'employee.user',
            'markedBy',
        ]);

        return response()->json([
            'success' => true,
            'data' => $attendance,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 4. UPDATE ATTENDANCE RECORD
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, EmployeeAttendance $attendance)
    {
        $validated = $request->validate([

            'status' => [
                'sometimes',
                'required',
                Rule::in([
                    'present',
                    'absent',
                    'half_day',
                    'leave',
                    'holiday',
                ]),
            ],

            'attendance_date' => 'sometimes|required|date',

            'check_in' => 'sometimes|nullable|date_format:H:i',

            'check_out' => 'sometimes|nullable|date_format:H:i',

            'remarks' => 'sometimes|nullable|string|max:1000',

        ]);

        $checkIn = $validated['check_in'] ??
            $attendance->check_in;

        $checkOut = $validated['check_out'] ??
            $attendance->check_out;

        if (
            !empty($checkIn) &&
            !empty($checkOut) &&
            $checkOut <= $checkIn
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Check-out time must be later than check-in time.',
            ], 422);
        }

        // Prevent duplicate employee/date records
        if (isset($validated['attendance_date'])) {

            $duplicate = EmployeeAttendance::where(
                'employee_id',
                $attendance->employee_id
            )
                ->whereDate(
                    'attendance_date',
                    $validated['attendance_date']
                )
                ->where('id', '!=', $attendance->id)
                ->exists();

            if ($duplicate) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attendance already exists for this employee and date.',
                ], 422);
            }
        }

        $attendance->update(array_merge(
            $validated,
            ['marked_by' => $request->user()->id]
        ));

        return response()->json([
            'success' => true,
            'message' => 'Attendance updated successfully.',
            'data' => $attendance->fresh()->load([
                'employee.user',
                'markedBy',
            ]),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 5. DELETE ATTENDANCE RECORD
    |--------------------------------------------------------------------------
    */

    public function destroy(EmployeeAttendance $attendance)
    {
        $attendance->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attendance record deleted successfully.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 6. ATTENDANCE STATISTICS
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

        $query = EmployeeAttendance::whereMonth(
            'attendance_date',
            $month
        )->whereYear(
            'attendance_date',
            $year
        );

        return response()->json([
            'success' => true,

            'data' => [
                'month' => $month,
                'year' => $year,

                'total_records' => (clone $query)->count(),

                'present' => (clone $query)
                    ->where('status', 'present')->count(),

                'absent' => (clone $query)
                    ->where('status', 'absent')->count(),

                'half_day' => (clone $query)
                    ->where('status', 'half_day')->count(),

                'leave' => (clone $query)
                    ->where('status', 'leave')->count(),

                'holiday' => (clone $query)
                    ->where('status', 'holiday')->count(),
            ],
        ]);
    }
}
