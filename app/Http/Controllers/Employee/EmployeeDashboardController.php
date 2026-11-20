<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeDashboardController extends Controller
{
    public function index(Request $request)
    {
        // Get the currently authenticated employee account
        $user = $request->user();

        // Find the employee profile linked to this account
        $employee = Employee::with('user')
            ->where('user_id', $user->id)
            ->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee profile not found.',
            ], 404);
        }

        $today = now();
        $currentMonth = $today->month;
        $currentYear = $today->year;

        // Attendance summary for the current month
        $attendanceQuery = $employee->attendances()
            ->whereMonth('attendance_date', $currentMonth)
            ->whereYear('attendance_date', $currentYear);

        $attendanceSummary = [
            'total' => (clone $attendanceQuery)->count(),
            'present' => (clone $attendanceQuery)->where('status', 'present')->count(),
            'absent' => (clone $attendanceQuery)->where('status', 'absent')->count(),
            'half_day' => (clone $attendanceQuery)->where('status', 'half_day')->count(),
            'leave' => (clone $attendanceQuery)->where('status', 'leave')->count(),
        ];

        // Leave summary for the current year
        $leaveSummary = [
            'total' => $employee->leaves()->count(),
            'pending' => $employee->leaves()
                ->where('status', 'pending')->count(),
            'approved' => $employee->leaves()
                ->where('status', 'approved')->count(),
            'rejected' => $employee->leaves()
                ->where('status', 'rejected')->count(),
            'approved_days_this_year' => $employee->leaves()
                ->where('status', 'approved')
                ->whereYear('from_date', $currentYear)
                ->sum('total_days'),
        ];

        // Recent attendance records
        $recentAttendance = $employee->attendances()
            ->orderByDesc('attendance_date')
            ->limit(5)
            ->get([
                'id',
                'attendance_date',
                'status',
                'check_in',
                'check_out',
                'remarks',
            ]);

        // Recent leave applications
        $recentLeaves = $employee->leaves()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get([
                'id',
                'leave_type',
                'from_date',
                'to_date',
                'total_days',
                'status',
                'remarks',
            ]);

        // Recent payslips (do not expose private file paths)
        $recentPayslips = $employee->payslips()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->limit(5)
            ->get([
                'id',
                'month',
                'year',
                'gross_salary',
                'deductions',
                'net_salary',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Employee dashboard data retrieved successfully.',

            'employee' => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->user?->name,
                'email' => $employee->user?->email,
                'phone' => $employee->user?->phone,
                'profile' => $employee->user?->profile,
                'date_of_birth' => $employee->date_of_birth,
                'gender' => $employee->gender,
                'department' => $employee->department,
                'designation' => $employee->designation,
                'joining_date' => $employee->joining_date,
                'employment_status' => $employee->employment_status,
            ],

            'summary' => [
                'attendance' => $attendanceSummary,
                'leave' => $leaveSummary,
                'payslip_count' => $employee->payslips()->count(),
            ],

            'recent_attendance' => $recentAttendance,
            'recent_leaves' => $recentLeaves,
            'recent_payslips' => $recentPayslips,
        ]);
    }
}
