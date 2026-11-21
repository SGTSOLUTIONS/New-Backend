<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EmployeeSalaryController extends Controller
{
    /**
     * Get salary details for the logged-in employee.
     */
    public function index(Request $request)
    {
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee record not found.',
            ], 404);
        }

        $today = now()->toDateString();

        // Get the currently effective salary record.
        $currentSalary = $employee->salaries()
            ->whereDate('effective_from', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today);
            })
            ->orderByDesc('effective_from')
            ->first();

        // Get salary revision history.
        $salaryHistory = $employee->salaries()
            ->orderByDesc('effective_from')
            ->get()
            ->map(function ($salary) {
                return [
                    'id' => $salary->id,
                    'effective_from' => $salary->effective_from,
                    'effective_to' => $salary->effective_to,
                    'basic_salary' => (float) $salary->basic_salary,
                    'hra' => (float) $salary->hra,
                    'allowances' => (float) $salary->allowances,
                    'gross_salary' => (float) $salary->gross_salary,
                    'pf' => (float) $salary->pf,
                    'esi' => (float) $salary->esi,
                    'professional_tax' => (float) $salary->professional_tax,
                    'other_deductions' => (float) $salary->other_deductions,
                    'total_deductions' => (
                        (float) $salary->pf +
                        (float) $salary->esi +
                        (float) $salary->professional_tax +
                        (float) $salary->other_deductions
                    ),
                    'net_salary' => (float) $salary->net_salary,
                ];
            });

        if (!$currentSalary) {
            return response()->json([
                'success' => true,
                'message' => 'No active salary record found.',
                'data' => [
                    'has_salary' => false,
                    'salary' => null,
                    'history' => $salaryHistory,
                ],
            ]);
        }

        $basic = (float) $currentSalary->basic_salary;
        $hra = (float) $currentSalary->hra;
        $allowances = (float) $currentSalary->allowances;

        $pf = (float) $currentSalary->pf;
        $esi = (float) $currentSalary->esi;
        $professionalTax = (float) $currentSalary->professional_tax;
        $otherDeductions = (float) $currentSalary->other_deductions;

        $grossSalary = (float) $currentSalary->gross_salary;

        $totalDeductions = $pf
            + $esi
            + $professionalTax
            + $otherDeductions;

        $netSalary = (float) $currentSalary->net_salary;

        return response()->json([
            'success' => true,
            'message' => 'Salary details retrieved successfully.',
            'data' => [
                'has_salary' => true,

                'salary' => [
                    'effective_from' => $currentSalary->effective_from,
                    'effective_to' => $currentSalary->effective_to,

                    // Earnings
                    'basic_salary' => $basic,
                    'hra' => $hra,
                    'conveyance_allowance' => 0,
                    'medical_allowance' => 0,
                    'other_allowances' => $allowances,
                    'allowances' => $allowances,
                    'gross_salary' => $grossSalary,

                    // Deductions
                    'pf_deduction' => $pf,
                    'esi_deduction' => $esi,
                    'professional_tax' => $professionalTax,
                    'other_deductions' => $otherDeductions,
                    'total_deductions' => $totalDeductions,

                    // Net salary
                    'net_salary' => $netSalary,
                ],

                'history' => $salaryHistory,
            ],
        ]);
    }
}
