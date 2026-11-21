<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EmployeeAttendanceController extends Controller
{
    /**
     * Get monthly attendance records for the logged-in employee.
     */
    public function index(Request $request)
    {
        $request->validate([
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $user = $request->user();

        $employee = $user->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee record not found.',
            ], 404);
        }

        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $records = $employee->attendances()
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->orderByDesc('attendance_date')
            ->get();

        // Attendance summary
        $summary = [
            'total_days' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'late' => 0,
            'half_day' => $records->where('status', 'half_day')->count(),
            'leave' => $records->where('status', 'leave')->count(),
            'holiday' => $records->where('status', 'holiday')->count(),
        ];

        // Format attendance records
        $attendanceRecords = $records->map(function ($record) {

            $workingHours = '-';

            if ($record->check_in && $record->check_out) {

                $checkIn = Carbon::parse($record->check_in);
                $checkOut = Carbon::parse($record->check_out);

                $minutes = $checkIn->diffInMinutes($checkOut);

                $hours = intdiv($minutes, 60);
                $remainingMinutes = $minutes % 60;

                $workingHours = sprintf(
                    '%02d:%02d',
                    $hours,
                    $remainingMinutes
                );
            }

            $date = Carbon::parse($record->attendance_date);

            return [
                'id' => $record->id,
                'date' => $date->format('Y-m-d'),
                'day' => $date->format('l'),
                'check_in' => $record->check_in
                    ? Carbon::parse($record->check_in)->format('h:i A')
                    : '-',
                'check_out' => $record->check_out
                    ? Carbon::parse($record->check_out)->format('h:i A')
                    : '-',
                'working_hours' => $workingHours,
                'status' => $record->status,
                'remarks' => $record->remarks,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Attendance records retrieved successfully.',
            'data' => [
                'month' => $month,
                'year' => $year,
                'summary' => $summary,
                'records' => $attendanceRecords,
            ],
        ]);
    }
}
