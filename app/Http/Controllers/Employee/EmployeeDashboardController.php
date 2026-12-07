<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EmployeeDashboardController extends Controller
{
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

        $today = now();
        $month = $today->month;
        $year = $today->year;

        $attendanceQuery = $employee->attendances()
            ->whereMonth('attendance_date', $month)
            ->whereYear('attendance_date', $year);

        $attendance = [
            'total_days' => (clone $attendanceQuery)->count(),
            'present' => (clone $attendanceQuery)->whereRaw('LOWER(status) = ?', ['present'])->count(),
            'absent' => (clone $attendanceQuery)->whereRaw('LOWER(status) = ?', ['absent'])->count(),
            'late' => (clone $attendanceQuery)->whereRaw('LOWER(status) = ?', ['late'])->count(),
            'half_day' => (clone $attendanceQuery)->whereRaw('LOWER(status) = ?', ['half_day'])->count(),
            'leave' => (clone $attendanceQuery)->whereRaw('LOWER(status) = ?', ['leave'])->count(),
        ];

        // ==========================================
        // DYNAMIC LEAVE BALANCE (1 per month)
        // ==========================================

        // 1. Leaves earned = 1 per month passed this year
        $leavesEarned = $month;

        // 2. Leaves used = Sum of all Approved + Paid leaves from Jan to Today
        $leavesUsed = $employee->leaves()
            ->whereYear('from_date', $year)
            ->where('status', 'approved')
            ->where('leave_category', 'paid')
            ->sum('total_days');

        // 3. Calculate remaining (Min: 0)
        $remaining = $leavesEarned - $leavesUsed;
        if ($remaining < 0) $remaining = 0;

        // 4. Pending requests
        $pendingRequests = $employee->leaves()
            ->whereYear('from_date', $year)
            ->where('status', 'pending')
            ->count();

        $leave = [
            'total' => 12, // Total allowed for the year
            'used' => (float) $leavesUsed,
            'remaining' => (float) $remaining,
            'pending' => $pendingRequests,
        ];

        $currentSalary = $employee->salaries()
            ->whereDate('effective_from', '<=', $today->toDateString())
            ->where(function ($query) use ($today) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today->toDateString());
            })
            ->orderByDesc('effective_from')
            ->first();

        $latestPayslip = $employee->payslips()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->first();

        $salary = [
            'monthly_salary' => $currentSalary ? (float) $currentSalary->net_salary : 0,
            'gross_salary' => $currentSalary ? (float) $currentSalary->gross_salary : 0,
            'last_paid' => null,
            'last_paid_month' => $latestPayslip
                ? sprintf('%04d-%02d', $latestPayslip->year, $latestPayslip->month)
                : null,
        ];

        $recentAttendance = $employee->attendances()
            ->orderByDesc('attendance_date')
            ->limit(5)
            ->get(['id', 'attendance_date', 'status', 'check_in', 'check_out', 'remarks']);

        $recentLeaves = $employee->leaves()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['id', 'leave_type', 'from_date', 'to_date', 'total_days', 'status', 'remarks', 'created_at']);

        $recentPayslips = $employee->payslips()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->limit(5)
            ->get(['id', 'month', 'year', 'gross_salary', 'deductions', 'net_salary']);

        $employeeDetails = [
            'id' => $employee->id,
            'employee_code' => $employee->employee_code,
            'name' => $employee->user?->name ?? $user->name,
            'email' => $employee->user?->email ?? $user->email,
            'phone' => $employee->user?->phone,
            'date_of_birth' => $employee->date_of_birth,
            'gender' => $employee->gender,
            'department' => $employee->department,
            'designation' => $employee->designation,
            'joining_date' => $employee->joining_date,
            'employment_status' => $employee->employment_status,
        ];

        $recentActivities = collect()
            ->merge($recentAttendance->map(fn ($item) => [
                'id' => 'attendance-' . $item->id,
                'title' => 'Attendance ' . ucfirst((string) $item->status),
                'description' => 'Attendance recorded for ' . $item->attendance_date,
                'created_at' => $item->attendance_date,
                'icon' => 'fa-calendar-check',
            ]))
            ->merge($recentLeaves->map(fn ($item) => [
                'id' => 'leave-' . $item->id,
                'title' => 'Leave ' . ucfirst((string) $item->status),
                'description' => $item->leave_type . ' (' . $item->from_date . ' to ' . $item->to_date . ')',
                'created_at' => $item->created_at,
                'icon' => 'fa-calendar-minus',
            ]))
            ->merge($recentPayslips->map(fn ($item) => [
                'id' => 'payslip-' . $item->id,
                'title' => 'Payslip available',
                'description' => sprintf('Payslip for %02d/%04d', $item->month, $item->year),
                'created_at' => sprintf('%04d-%02d-01', $item->year, $item->month),
                'icon' => 'fa-file-invoice-dollar',
            ]))
            ->sortByDesc('created_at')
            ->take(8)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Employee dashboard data retrieved successfully.',
            'data' => [
                'employee' => $employeeDetails,
                'attendance' => $attendance,
                'leave' => $leave,
                'salary' => $salary,
                'recent_activities' => $recentActivities,
                'recent_attendance' => $recentAttendance,
                'recent_leaves' => $recentLeaves,
                'recent_payslips' => $recentPayslips,
            ],
        ]);
    }
}
