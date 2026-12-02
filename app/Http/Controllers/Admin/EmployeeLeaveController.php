<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use InvalidArgumentException;

class EmployeeLeaveController extends Controller
{
    /**
     * Calculate leave days using the duration selected for the first
     * and last dates. All dates between them count as full days.
     */
    private function calculateLeaveDays(
        string $fromDate,
        string $toDate,
        string $fromDuration,
        string $toDuration
    ): float {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->startOfDay();

        if ($to->lt($from)) {
            throw new InvalidArgumentException(
                'To date must be on or after From date.'
            );
        }

        // A single calendar date has only one duration selection.
        if ($from->isSameDay($to)) {
            if ($fromDuration !== $toDuration) {
                throw new InvalidArgumentException(
                    'For a single-day leave, select the same duration for both dates.'
                );
            }

            return $fromDuration === 'full_day' ? 1.0 : 0.5;
        }

        $totalDays = (int) $from->diffInDays($to) + 1;

        if ($fromDuration !== 'full_day') {
            $totalDays -= 0.5;
        }

        if ($toDuration !== 'full_day') {
            $totalDays -= 0.5;
        }

        return (float) $totalDays;
    }

    /**
     * 1. DISPLAY ALL LEAVE RECORDS
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'nullable|integer|exists:employees,id',
            'status' => [
                'nullable',
                Rule::in(['pending', 'approved', 'rejected']),
            ],
            'leave_type' => 'nullable|string|max:100',
            'leave_category' => [
                'nullable',
                Rule::in(['paid', 'unpaid']),
            ],
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = EmployeeLeave::with([
            'employee.user',
            'enteredBy',
        ]);

        if (!empty($validated['employee_id'])) {
            $query->where('employee_id', $validated['employee_id']);
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['leave_type'])) {
            $query->where('leave_type', $validated['leave_type']);
        }

        if (!empty($validated['leave_category'])) {
            $query->where('leave_category', $validated['leave_category']);
        }

        if (!empty($validated['month'])) {
            $query->whereMonth('from_date', $validated['month']);
        }

        if (!empty($validated['year'])) {
            $query->whereYear('from_date', $validated['year']);
        }

        $leaves = $query
            ->orderByDesc('from_date')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Leave records retrieved successfully.',
            'data' => $leaves,
        ]);
    }

    /**
     * 2. CREATE EMPLOYEE LEAVE RECORD
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],
            'leave_type' => [
                'required',
                'string',
                'max:100',
            ],
            'leave_category' => [
                'required',
                Rule::in(['paid', 'unpaid']),
            ],
            'from_date' => [
                'required',
                'date',
            ],
            'to_date' => [
                'required',
                'date',
                'after_or_equal:from_date',
            ],
            'from_day_duration' => [
                'sometimes',
                'required',
                Rule::in(['full_day', 'first_half', 'second_half']),
            ],
            'to_day_duration' => [
                'sometimes',
                'required',
                Rule::in(['full_day', 'first_half', 'second_half']),
            ],
            'status' => [
                'required',
                Rule::in(['pending', 'approved', 'rejected']),
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $employee = Employee::where('id', $validated['employee_id'])
            ->where('employment_status', 'active')
            ->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found or is not active.',
            ], 422);
        }

        $fromDuration = $validated['from_day_duration'] ?? 'full_day';
        $toDuration = $validated['to_day_duration'] ?? 'full_day';

        try {
            $totalDays = $this->calculateLeaveDays(
                $validated['from_date'],
                $validated['to_date'],
                $fromDuration,
                $toDuration
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $leave = EmployeeLeave::create([
            'employee_id' => $employee->id,
            'leave_type' => $validated['leave_type'],
            'leave_category' => $validated['leave_category'],
            'from_date' => Carbon::parse($validated['from_date'])->toDateString(),
            'to_date' => Carbon::parse($validated['to_date'])->toDateString(),
            'from_day_duration' => $fromDuration,
            'to_day_duration' => $toDuration,
            'total_days' => $totalDays,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
            'entered_by' => $request->user()->id,
        ]);

        $leave->load([
            'employee.user',
            'enteredBy',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record created successfully.',
            'data' => $leave,
        ], 201);
    }

    /**
     * 3. DISPLAY SINGLE LEAVE RECORD
     *
     * Explicit ID lookup avoids route model binding mismatch.
     */
    public function show($leave)
    {
        $leaveRecord = EmployeeLeave::with([
            'employee.user',
            'enteredBy',
        ])->findOrFail($leave);

        return response()->json([
            'success' => true,
            'message' => 'Leave record retrieved successfully.',
            'data' => $leaveRecord,
        ]);
    }

    /**
     * 4. UPDATE EMPLOYEE LEAVE RECORD
     *
     * Explicitly retrieve the existing record by ID.
     */
    public function update(Request $request, $leave)
    {
        $validated = $request->validate([
            'leave_type' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],
            'leave_category' => [
                'sometimes',
                'required',
                Rule::in(['paid', 'unpaid']),
            ],
            'from_date' => [
                'sometimes',
                'required',
                'date',
            ],
            'to_date' => [
                'sometimes',
                'required',
                'date',
            ],
            'from_day_duration' => [
                'sometimes',
                'required',
                Rule::in(['full_day', 'first_half', 'second_half']),
            ],
            'to_day_duration' => [
                'sometimes',
                'required',
                Rule::in(['full_day', 'first_half', 'second_half']),
            ],
            'status' => [
                'sometimes',
                'required',
                Rule::in(['pending', 'approved', 'rejected']),
            ],
            'remarks' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $leaveRecord = EmployeeLeave::findOrFail($leave);

        $fromDate = Carbon::parse(
            $validated['from_date'] ?? $leaveRecord->from_date
        );

        $toDate = Carbon::parse(
            $validated['to_date'] ?? $leaveRecord->to_date
        );

        if ($toDate->lt($fromDate)) {
            return response()->json([
                'success' => false,
                'message' => 'To date must be on or after From date.',
            ], 422);
        }

        $fromDuration = $validated['from_day_duration']
            ?? $leaveRecord->from_day_duration
            ?? 'full_day';

        $toDuration = $validated['to_day_duration']
            ?? $leaveRecord->to_day_duration
            ?? 'full_day';

        try {
            $totalDays = $this->calculateLeaveDays(
                $fromDate->toDateString(),
                $toDate->toDateString(),
                $fromDuration,
                $toDuration
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $updateData = [
            'from_date' => $fromDate->toDateString(),
            'to_date' => $toDate->toDateString(),
            'from_day_duration' => $fromDuration,
            'to_day_duration' => $toDuration,
            'total_days' => $totalDays,
            'entered_by' => $request->user()->id,
        ];

        foreach ([
            'leave_type',
            'leave_category',
            'status',
            'remarks',
        ] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        $updatedLeave = DB::transaction(function () use (
            $leaveRecord,
            $updateData
        ) {
            $leaveRecord->forceFill($updateData);
            $leaveRecord->saveOrFail();

            return EmployeeLeave::with([
                'employee.user',
                'enteredBy',
            ])->findOrFail($leaveRecord->id);
        });

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record updated successfully.',
            'data' => $updatedLeave,
        ]);
    }

    /**
     * 5. DELETE LEAVE RECORD
     */
    public function destroy($leave)
    {
        $leaveRecord = EmployeeLeave::findOrFail($leave);

        $leaveRecord->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record deleted successfully.',
        ]);
    }

    /**
     * 6. LEAVE STATISTICS
     */
    public function statistics(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'employee_id' => 'nullable|integer|exists:employees,id',
        ]);

        $month = $validated['month'] ?? now()->month;
        $year = $validated['year'] ?? now()->year;

        $query = EmployeeLeave::whereMonth('from_date', $month)
            ->whereYear('from_date', $year);

        if (!empty($validated['employee_id'])) {
            $query->where('employee_id', $validated['employee_id']);
        }

        $total = (clone $query)->count();

        $pending = (clone $query)
            ->where('status', 'pending')
            ->count();

        $approved = (clone $query)
            ->where('status', 'approved')
            ->count();

        $rejected = (clone $query)
            ->where('status', 'rejected')
            ->count();

        $approvedDays = (clone $query)
            ->where('status', 'approved')
            ->sum('total_days');

        $paidDays = (clone $query)
            ->where('status', 'approved')
            ->where('leave_category', 'paid')
            ->sum('total_days');

        $unpaidDays = (clone $query)
            ->where('status', 'approved')
            ->where('leave_category', 'unpaid')
            ->sum('total_days');

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month,
                'year' => $year,

                'total' => $total,
                'total_records' => $total,
                'total_leaves' => $total,

                'pending' => $pending,
                'approved' => $approved,
                'rejected' => $rejected,

                'pending_leaves' => $pending,
                'approved_leaves' => $approved,
                'rejected_leaves' => $rejected,

                'total_leave_days' => (float) $approvedDays,
                'paid_leave_days' => (float) $paidDays,
                'unpaid_leave_days' => (float) $unpaidDays,
            ],
        ]);
    }
}
