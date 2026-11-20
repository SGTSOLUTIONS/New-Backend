<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeePayslip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class EmployeePayslipController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1. DISPLAY ALL EMPLOYEE PAYSLIPS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'nullable|integer|exists:employees,id',
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:2100',
        ]);

        $query = EmployeePayslip::with([
            'employee.user',
            'uploadedBy',
        ]);

        if (isset($validated['employee_id'])) {
            $query->where('employee_id', $validated['employee_id']);
        }

        if (isset($validated['month'])) {
            $query->where('month', $validated['month']);
        }

        if (isset($validated['year'])) {
            $query->where('year', $validated['year']);
        }

        $payslips = $query
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Payslips retrieved successfully.',
            'data' => $payslips,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 2. UPLOAD EMPLOYEE PAYSLIP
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

            'month' => 'required|integer|between:1,12',

            'year' => 'required|integer|min:2000|max:2100',

            'gross_salary' => 'nullable|numeric|min:0',

            'deductions' => 'nullable|numeric|min:0',

            'net_salary' => 'nullable|numeric|min:0',

            'file' => 'required|file|mimes:pdf|max:5120',

        ]);

        // Verify employee
        $employee = Employee::find($validated['employee_id']);

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found.',
            ], 404);
        }

        // Validate salary calculation when all values are supplied
        if (
            isset($validated['gross_salary']) &&
            isset($validated['deductions']) &&
            isset($validated['net_salary'])
        ) {
            $expectedNet = round(
                $validated['gross_salary'] - $validated['deductions'],
                2
            );

            if (abs($expectedNet - $validated['net_salary']) > 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'Net salary must equal gross salary minus deductions.',
                ], 422);
            }
        }

        // Store PDF in private local storage
        $filePath = $request->file('file')->store(
            "employee-payslips/{$employee->employee_code}",
            'local'
        );

        try {

            $result = DB::transaction(function () use (
                $validated,
                $request,
                $filePath
            ) {

                // Find existing payslip for same employee/month/year
                $payslip = EmployeePayslip::where(
                    'employee_id',
                    $validated['employee_id']
                )
                    ->where('month', $validated['month'])
                    ->where('year', $validated['year'])
                    ->lockForUpdate()
                    ->first();

                $oldFilePath = $payslip?->file_path;

                if (!$payslip) {
                    $payslip = new EmployeePayslip();
                }

                $payslip->fill([

                    'employee_id' => $validated['employee_id'],

                    'month' => $validated['month'],

                    'year' => $validated['year'],

                    'gross_salary' => $validated['gross_salary'] ?? null,

                    'deductions' => $validated['deductions'] ?? null,

                    'net_salary' => $validated['net_salary'] ?? null,

                    'file_path' => $filePath,

                    'uploaded_by' => $request->user()->id,

                ]);

                $payslip->save();

                return [
                    'payslip' => $payslip,
                    'old_file_path' => $oldFilePath,
                ];
            });

            // Delete old PDF only after database update succeeds
            if (
                $result['old_file_path'] &&
                $result['old_file_path'] !== $filePath
            ) {
                Storage::disk('local')->delete(
                    $result['old_file_path']
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Payslip uploaded successfully.',
                'data' => $result['payslip']->load([
                    'employee.user',
                    'uploadedBy',
                ]),
            ], 201);

        } catch (Throwable $e) {

            // Remove newly uploaded file if database operation fails
            Storage::disk('local')->delete($filePath);

            throw $e;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 3. DISPLAY INDIVIDUAL PAYSLIP
    |--------------------------------------------------------------------------
    */

    public function show(EmployeePayslip $payslip)
    {
        $payslip->load([
            'employee.user',
            'uploadedBy',
        ]);

        return response()->json([
            'success' => true,
            'data' => $payslip,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 4. UPDATE / REPLACE PAYSLIP
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, EmployeePayslip $payslip)
    {
        $validated = $request->validate([

            'gross_salary' => 'sometimes|nullable|numeric|min:0',

            'deductions' => 'sometimes|nullable|numeric|min:0',

            'net_salary' => 'sometimes|nullable|numeric|min:0',

            'file' => 'sometimes|nullable|file|mimes:pdf|max:5120',

        ]);

        $gross = $validated['gross_salary'] ?? $payslip->gross_salary;
        $deductions = $validated['deductions'] ?? $payslip->deductions;
        $net = $validated['net_salary'] ?? $payslip->net_salary;

        if (
            $gross !== null &&
            $deductions !== null &&
            $net !== null
        ) {
            $expectedNet = round($gross - $deductions, 2);

            if (abs($expectedNet - $net) > 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'Net salary must equal gross salary minus deductions.',
                ], 422);
            }
        }

        $newFilePath = null;

        if ($request->hasFile('file')) {

            $employee = $payslip->employee;

            $newFilePath = $request->file('file')->store(
                "employee-payslips/{$employee->employee_code}",
                'local'
            );
        }

        $oldFilePath = $payslip->file_path;

        try {

            DB::transaction(function () use (
                $validated,
                $request,
                $payslip,
                $newFilePath
            ) {

                $payslip->fill(array_intersect_key(
                    $validated,
                    array_flip([
                        'gross_salary',
                        'deductions',
                        'net_salary',
                    ])
                ));

                if ($newFilePath) {
                    $payslip->file_path = $newFilePath;
                }

                $payslip->uploaded_by = $request->user()->id;

                $payslip->save();
            });

            // Delete replaced PDF after successful update
            if ($newFilePath && $oldFilePath) {
                Storage::disk('local')->delete($oldFilePath);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payslip updated successfully.',
                'data' => $payslip->fresh()->load([
                    'employee.user',
                    'uploadedBy',
                ]),
            ]);

        } catch (Throwable $e) {

            if ($newFilePath) {
                Storage::disk('local')->delete($newFilePath);
            }

            throw $e;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 5. DELETE PAYSLIP
    |--------------------------------------------------------------------------
    */

    public function destroy(EmployeePayslip $payslip)
    {
        $filePath = $payslip->file_path;

        DB::transaction(function () use ($payslip) {
            $payslip->delete();
        });

        if ($filePath) {
            Storage::disk('local')->delete($filePath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payslip deleted successfully.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 6. PAYSLIP STATISTICS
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

        $query = EmployeePayslip::where('month', $month)
            ->where('year', $year);

        return response()->json([
            'success' => true,

            'data' => [
                'month' => $month,

                'year' => $year,

                'total_payslips' => (clone $query)->count(),

                'total_gross_salary' => (clone $query)
                    ->sum('gross_salary'),

                'total_deductions' => (clone $query)
                    ->sum('deductions'),

                'total_net_salary' => (clone $query)
                    ->sum('net_salary'),
            ],
        ]);
    }
}
