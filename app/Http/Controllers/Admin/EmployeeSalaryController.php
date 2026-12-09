<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class EmployeeSalaryController extends Controller
{
    /**
     * Display employee salary details and salary history.
     */
    public function show(Request $request, Employee $employee)
    {
        // Get the year from the request, default to the current year
        $year = $request->query('year', date('Y'));

        $employee->load([
            'user',
            'salaries' => function ($query) use ($year) {
                $query->whereYear('effective_from', $year)
                      ->orderByDesc('effective_from');
            },
        ]);

        return response()->json([
            'success' => true,
            'data' => $employee,
        ]);
    }

    /**
     * Calculate gross salary and net salary.
     */
    private function calculateSalary(array $data): array
    {
        $gross = round(
            (float) $data['basic_salary'] +
            (float) $data['hra'] +
            (float) $data['allowances'],
            2
        );

        $deductions = round(
            (float) $data['pf'] +
            (float) $data['esi'] +
            (float) $data['professional_tax'] +
            (float) ($data['lop'] ?? 0) +
            (float) $data['other_deductions'],
            2
        );

        $net = round($gross - $deductions, 2);

        if ($net < 0) {
            throw ValidationException::withMessages([
                'other_deductions' => [
                    'Total deductions cannot exceed gross salary.',
                ],
            ]);
        }

        return [
            'gross_salary' => $gross,
            'net_salary' => $net,
        ];
    }

    /**
     * Add a new salary or salary revision.
     */
    public function store(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'hra' => 'required|numeric|min:0',
            'allowances' => 'required|numeric|min:0',
            'pf' => 'required|numeric|min:0',
            'esi' => 'required|numeric|min:0',
            'professional_tax' => 'required|numeric|min:0',
            'lop' => 'nullable|numeric|min:0',
            'other_deductions' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
        ]);

        $salary = DB::transaction(function () use ($employee, $validated) {

            $effectiveFrom = Carbon::parse(
                $validated['effective_from']
            )->startOfDay();

            $existingSalaries = $employee->salaries()
                ->lockForUpdate()
                ->orderBy('effective_from')
                ->get();

            // Prevent duplicate effective dates.
            $duplicate = $existingSalaries->first(function ($record) use ($effectiveFrom) {
                return Carbon::parse($record->effective_from)
                    ->isSameDay($effectiveFrom);
            });

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'effective_from' => [
                        'A salary record already exists for this effective date.',
                    ],
                ]);
            }

            // Do not insert before an existing future revision.
            $futureSalary = $existingSalaries->first(function ($record) use ($effectiveFrom) {
                return Carbon::parse($record->effective_from)
                    ->greaterThan($effectiveFrom);
            });

            if ($futureSalary) {
                throw ValidationException::withMessages([
                    'effective_from' => [
                        'This date conflicts with an existing future salary revision.',
                    ],
                ]);
            }

            // Find the previous salary active on this date.
            $previousSalary = $existingSalaries->first(function ($record) use ($effectiveFrom) {

                $start = Carbon::parse($record->effective_from);

                $end = $record->effective_to
                    ? Carbon::parse($record->effective_to)
                    : null;

                return $start->lessThanOrEqualTo($effectiveFrom)
                    && ($end === null || $end->greaterThanOrEqualTo($effectiveFrom));
            });

            // Close the previous salary one day before the new salary.
            if ($previousSalary) {
                $previousSalary->update([
                    'effective_to' => $effectiveFrom
                        ->copy()
                        ->subDay()
                        ->toDateString(),
                ]);
            }

            $calculated = $this->calculateSalary($validated);

            return $employee->salaries()->create([
                'basic_salary' => $validated['basic_salary'],
                'hra' => $validated['hra'],
                'allowances' => $validated['allowances'],
                'gross_salary' => $calculated['gross_salary'],

                'pf' => $validated['pf'],
                'esi' => $validated['esi'],
                'professional_tax' => $validated['professional_tax'],
                'lop' => $validated['lop'] ?? 0,
                'other_deductions' => $validated['other_deductions'],

                'net_salary' => $calculated['net_salary'],

                'effective_from' => $effectiveFrom->toDateString(),
                'effective_to' => null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Salary details saved successfully.',
            'data' => $salary,
        ], 201);
    }

    /**
     * Update salary amounts and effective dates.
     */
    public function update(
        Request $request,
        Employee $employee,
        EmployeeSalary $salary
    ) {
        if ((int) $salary->employee_id !== (int) $employee->id) {
            return response()->json([
                'success' => false,
                'message' => 'Salary record does not belong to this employee.',
            ], 404);
        }

        $validated = $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'hra' => 'required|numeric|min:0',
            'allowances' => 'required|numeric|min:0',
            'pf' => 'required|numeric|min:0',
            'esi' => 'required|numeric|min:0',
            'professional_tax' => 'required|numeric|min:0',
            'lop' => 'nullable|numeric|min:0',
            'other_deductions' => 'required|numeric|min:0',

            'effective_from' => 'sometimes|required|date',
            'effective_to' => 'sometimes|nullable|date',
        ]);

        $updatedSalary = DB::transaction(function () use (
            $employee,
            $salary,
            $validated,
            $request
        ) {

            $records = $employee->salaries()
                ->lockForUpdate()
                ->orderBy('effective_from')
                ->get();

            $current = $records->firstWhere('id', $salary->id);

            if (!$current) {
                abort(404, 'Salary record not found.');
            }

            $oldStart = Carbon::parse($current->effective_from);

            $newStart = $request->exists('effective_from')
                ? Carbon::parse($validated['effective_from'])->startOfDay()
                : $oldStart->copy();

            $newEnd = $request->exists('effective_to')
                ? (
                    $validated['effective_to']
                        ? Carbon::parse($validated['effective_to'])->startOfDay()
                        : null
                )
                : (
                    $current->effective_to
                        ? Carbon::parse($current->effective_to)->startOfDay()
                        : null
                );

            if ($newEnd && $newEnd->lessThan($newStart)) {
                throw ValidationException::withMessages([
                    'effective_to' => [
                        'Effective To cannot be earlier than Effective From.',
                    ],
                ]);
            }

            $index = $records->search(
                fn ($record) => (int) $record->id === (int) $current->id
            );

            $previous = $index > 0
                ? $records[$index - 1]
                : null;

            $next = $index < $records->count() - 1
                ? $records[$index + 1]
                : null;

            // Do not allow salary records to change their historical order.
            if ($previous && $newStart->lessThanOrEqualTo(
                Carbon::parse($previous->effective_from)
            )) {
                throw ValidationException::withMessages([
                    'effective_from' => [
                        'Effective From must be after the previous salary start date.',
                    ],
                ]);
            }

            if ($next && $newStart->greaterThanOrEqualTo(
                Carbon::parse($next->effective_from)
            )) {
                throw ValidationException::withMessages([
                    'effective_from' => [
                        'Effective From must be before the next salary start date.',
                    ],
                ]);
            }

            // Do not allow overlapping salary periods.
            if ($next) {
                $nextStart = Carbon::parse($next->effective_from);

                if (!$newEnd || $newEnd->greaterThanOrEqualTo($nextStart)) {
                    throw ValidationException::withMessages([
                        'effective_to' => [
                            'Effective To must be before the next salary effective date.',
                        ],
                    ]);
                }
            }

            // Automatically adjust the previous salary period.
            if ($previous) {
                $previousEnd = $newStart->copy()->subDay();

                if (Carbon::parse($previous->effective_from)
                    ->greaterThan($previousEnd)) {
                    throw ValidationException::withMessages([
                        'effective_from' => [
                            'The selected date would create an invalid previous salary period.',
                        ],
                    ]);
                }

                $previous->update([
                    'effective_to' => $previousEnd->toDateString(),
                ]);
            }

            $calculated = $this->calculateSalary($validated);

            $current->update([
                'basic_salary' => $validated['basic_salary'],
                'hra' => $validated['hra'],
                'allowances' => $validated['allowances'],
                'gross_salary' => $calculated['gross_salary'],

                'pf' => $validated['pf'],
                'esi' => $validated['esi'],
                'professional_tax' => $validated['professional_tax'],
                'lop' => $validated['lop'] ?? 0,
                'other_deductions' => $validated['other_deductions'],

                'net_salary' => $calculated['net_salary'],

                'effective_from' => $newStart->toDateString(),
                'effective_to' => $newEnd?->toDateString(),
            ]);

            return $current->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Salary record updated successfully.',
            'data' => $updatedSalary,
        ]);
    }

    /**
     * End an employee salary record.
     * Useful when an employee resigns.
     */
    public function end(
        Request $request,
        Employee $employee,
        EmployeeSalary $salary
    ) {
        if ((int) $salary->employee_id !== (int) $employee->id) {
            return response()->json([
                'success' => false,
                'message' => 'Salary record does not belong to this employee.',
            ], 404);
        }

        $validated = $request->validate([
            'effective_to' => 'required|date',
        ]);

        $updatedSalary = DB::transaction(function () use (
            $employee,
            $salary,
            $validated
        ) {

            $records = $employee->salaries()
                ->lockForUpdate()
                ->orderBy('effective_from')
                ->get();

            $current = $records->firstWhere('id', $salary->id);

            if (!$current) {
                abort(404, 'Salary record not found.');
            }

            $endDate = Carbon::parse($validated['effective_to'])->startOfDay();
            $startDate = Carbon::parse($current->effective_from);

            if ($endDate->lessThan($startDate)) {
                throw ValidationException::withMessages([
                    'effective_to' => [
                        'The end date cannot be before the salary start date.',
                    ],
                ]);
            }

            $next = $records->first(function ($record) use ($startDate, $current) {
                return (int) $record->id !== (int) $current->id
                    && Carbon::parse($record->effective_from)->greaterThan($startDate);
            });

            if ($next && $endDate->greaterThanOrEqualTo(
                Carbon::parse($next->effective_from)
            )) {
                throw ValidationException::withMessages([
                    'effective_to' => [
                        'The end date must be before the next salary revision.',
                    ],
                ]);
            }

            $current->update([
                'effective_to' => $endDate->toDateString(),
            ]);

            return $current->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Salary period ended successfully.',
            'data' => $updatedSalary,
        ]);
    }

    /**
     * Delete an employee salary record.
     */
    public function destroy(Employee $employee, EmployeeSalary $salary)
    {
        if ((int) $salary->employee_id !== (int) $employee->id) {
            return response()->json([
                'success' => false,
                'message' => 'Salary record does not belong to this employee.',
            ], 404);
        }

        $salary->delete();

        return response()->json([
            'success' => true,
            'message' => 'Salary record deleted successfully.',
        ]);
    }
}
