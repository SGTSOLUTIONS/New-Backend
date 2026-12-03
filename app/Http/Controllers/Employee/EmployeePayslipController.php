<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeePayslipController extends Controller
{
    /**
     * Get payslips for the logged-in employee.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee record not found.',
            ], 404);
        }

        $year = (int) ($validated['year'] ?? now()->year);

        $payslips = $employee->payslips()
            ->where('year', $year)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $records = $payslips->map(function ($payslip) {

            $fileAvailable = !empty($payslip->file_path)
                && Storage::disk('local')->exists($payslip->file_path);

            $monthName = date(
                'F',
                mktime(0, 0, 0, (int) $payslip->month, 1)
            );

            return [
                'id' => $payslip->id,

                'month' => (int) $payslip->month,
                'month_name' => $monthName,
                'year' => (int) $payslip->year,

                // NEW FIELDS ADDED HERE
                'working_days' => (float) ($payslip->working_days ?? 0),
                'lop_days' => (float) ($payslip->lop_days ?? 0),
                'paid_date' => $payslip->paid_date ? $payslip->paid_date->format('Y-m-d') : null,

                'gross_salary' => (float) ($payslip->gross_salary ?? 0),
                'total_deductions' => (float) ($payslip->deductions ?? 0),
                'deductions' => (float) ($payslip->deductions ?? 0),
                'net_salary' => (float) ($payslip->net_salary ?? 0),

                // Use the DB status if it exists, otherwise fallback to file check
                'status' => $payslip->status ?? ($fileAvailable ? 'available' : 'not_available'),

                'file_name' => $fileAvailable
                    ? ($payslip->file_name ?? basename($payslip->file_path))
                    : null,

                'file_available' => $fileAvailable,

                'download_url' => $fileAvailable
                    ? url('/api/employee/payslips/' . $payslip->id . '/download')
                    : null,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Payslips retrieved successfully.',

            'data' => [
                'year' => $year,
                'total_payslips' => $records->count(),

                'total_gross_salary' => $records->sum('gross_salary'),
                'total_deductions' => $records->sum('total_deductions'),
                'total_net_salary' => $records->sum('net_salary'),

                'payslips' => $records,
            ],
        ]);
    }
}
