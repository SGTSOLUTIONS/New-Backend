<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EmployeeSalaryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $employee = $user->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee record not found.',
            ], 404);
        }

        $today = now()->toDateString();

        // ==========================================
        // FIX: Fallback to latest salary if no active salary
        // ==========================================
        // 1. Try to get the currently active salary
        $currentSalary = $employee->salaries()
            ->whereDate('effective_from', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today);
            })
            ->orderByDesc('effective_from')
            ->first();

        // 2. If no active salary, grab the most recent salary record
        if (!$currentSalary) {
            $currentSalary = $employee->salaries()
                ->whereDate('effective_from', '<=', $today)
                ->orderByDesc('effective_from')
                ->first();
        }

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
                    'lop' => (float) ($salary->lop ?? 0),
                    'other_deductions' => (float) $salary->other_deductions,
                    'total_deductions' => (
                        (float) $salary->pf +
                        (float) $salary->esi +
                        (float) $salary->professional_tax +
                        (float) ($salary->lop ?? 0) +
                        (float) $salary->other_deductions
                    ),
                    'net_salary' => (float) $salary->net_salary,
                ];
            });

        $employeeDetails = [
            'name' => $user->name,
            'email' => $user->email,
            'employee_code' => $employee->employee_code,
            'department' => $employee->department,
            'designation' => $employee->designation,
            'employment_status' => $employee->employment_status,
        ];

        if (!$currentSalary) {
            return response()->json([
                'success' => true,
                'message' => 'No salary record found.',
                'data' => [
                    'employee' => $employeeDetails,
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
        $lop = (float) ($currentSalary->lop ?? 0);
        $otherDeductions = (float) $currentSalary->other_deductions;
        $grossSalary = (float) $currentSalary->gross_salary;

        $totalDeductions = $pf + $esi + $professionalTax + $lop + $otherDeductions;
        $netSalary = (float) $currentSalary->net_salary;

        return response()->json([
            'success' => true,
            'message' => 'Salary details retrieved successfully.',
            'data' => [
                'employee' => $employeeDetails,
                'has_salary' => true,
                'salary' => [
                    'effective_from' => $currentSalary->effective_from,
                    'effective_to' => $currentSalary->effective_to,
                    'basic_salary' => $basic,
                    'hra' => $hra,
                    'conveyance_allowance' => 0,
                    'medical_allowance' => 0,
                    'other_allowances' => $allowances,
                    'allowances' => $allowances,
                    'gross_salary' => $grossSalary,
                    'pf_deduction' => $pf,
                    'esi_deduction' => $esi,
                    'professional_tax' => $professionalTax,
                    'lop' => $lop,
                    'other_deductions' => $otherDeductions,
                    'total_deductions' => $totalDeductions,
                    'net_salary' => $netSalary,
                ],
                'history' => $salaryHistory,
            ],
        ]);
    }
}
