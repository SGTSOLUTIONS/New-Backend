<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use InvalidArgumentException;

class EmployeeLeaveController extends Controller
{
    private function calculateLeaveDays(
        string $fromDate,
        string $toDate,
        string $fromDuration,
        string $toDuration
    ): float {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->startOfDay();

        $allowedDurations = ['full_day', 'first_half', 'second_half'];

        if ($to->lt($from)) {
            throw new InvalidArgumentException('To date must be on or after From date.');
        }

        if (
            !in_array($fromDuration, $allowedDurations, true) ||
            !in_array($toDuration, $allowedDurations, true)
        ) {
            throw new InvalidArgumentException('Invalid leave duration.');
        }

        if ($from->isSameDay($to)) {
            if ($fromDuration !== 'full_day' || $toDuration !== 'full_day') {
                return 0.5;
            }
            return 1.0;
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

    public function index(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'nullable|integer|exists:employees,id',
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'leave_type' => 'nullable|string|max:100',
            'leave_category' => ['nullable', Rule::in(['paid', 'unpaid'])],
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = EmployeeLeave::with(['employee.user', 'enteredBy']);

        if (!empty($validated['employee_id'])) $query->where('employee_id', $validated['employee_id']);
        if (!empty($validated['status'])) $query->where('status', $validated['status']);
        if (!empty($validated['leave_type'])) $query->where('leave_type', $validated['leave_type']);
        if (!empty($validated['leave_category'])) $query->where('leave_category', $validated['leave_category']);
        if (!empty($validated['month'])) $query->whereMonth('from_date', $validated['month']);
        if (!empty($validated['year'])) $query->whereYear('from_date', $validated['year']);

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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type' => ['required', 'string', 'max:100'],
            'leave_category' => ['required', Rule::in(['paid', 'unpaid'])],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'from_day_duration' => ['required', Rule::in(['full_day', 'first_half', 'second_half'])],
            'to_day_duration' => ['required', Rule::in(['full_day', 'first_half', 'second_half'])],
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $employee = Employee::where('id', $validated['employee_id'])->where('employment_status', 'active')->first();

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employee not found or is not active.'], 422);
        }

        $fromDate = Carbon::parse($validated['from_date']);
        $toDate = Carbon::parse($validated['to_date']);
        $fromDuration = $validated['from_day_duration'];

        if ($fromDate->isSameDay($toDate)) {
            $toDuration = $fromDuration;
        } else {
            $toDuration = $validated['to_day_duration'];
        }

        try {
            $totalDays = $this->calculateLeaveDays(
                $fromDate->toDateString(), $toDate->toDateString(), $fromDuration, $toDuration
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        // ==========================================
        // AUTO-CHECK FOR MONTHLY LIMIT
        // ==========================================
        $year = $fromDate->year;
        $month = $fromDate->month;

        // How many paid leaves have they already taken in this specific month?
        $paidLeavesThisMonth = EmployeeLeave::where('employee_id', $employee->id)
            ->whereYear('from_date', $year)
            ->whereMonth('from_date', $month)
            ->where('status', 'approved')
            ->where('leave_category', 'paid')
            ->sum('total_days');

        // If they already took 1 paid leave this month, force this one to Unpaid
        if ($validated['leave_category'] === 'paid' && $paidLeavesThisMonth >= 1) {
            $validated['leave_category'] = 'unpaid';
            $validated['remarks'] = trim(($validated['remarks'] ?? '') . " (Auto-switched to Unpaid: 1 Paid Leave per month limit reached.)");
        }

        $leave = EmployeeLeave::create([
            'employee_id' => $employee->id,
            'leave_type' => $validated['leave_type'],
            'leave_category' => $validated['leave_category'],
            'from_date' => $fromDate->toDateString(),
            'to_date' => $toDate->toDateString(),
            'from_day_duration' => $fromDuration,
            'to_day_duration' => $toDuration,
            'total_days' => $totalDays,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
            'entered_by' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record created successfully.',
            'data' => $leave->load(['employee.user', 'enteredBy']),
        ], 201);
    }

    public function show($leave)
    {
        $leaveRecord = EmployeeLeave::with(['employee.user', 'enteredBy'])->findOrFail($leave);
        return response()->json(['success' => true, 'message' => 'Leave record retrieved successfully.', 'data' => $leaveRecord]);
    }

    public function update(Request $request, $leave)
    {
        $validated = $request->validate([
            'leave_type' => ['sometimes', 'required', 'string', 'max:100'],
            'leave_category' => ['sometimes', 'required', Rule::in(['paid', 'unpaid'])],
            'from_date' => ['sometimes', 'required', 'date'],
            'to_date' => ['sometimes', 'required', 'date'],
            'from_day_duration' => ['sometimes', 'required', Rule::in(['full_day', 'first_half', 'second_half'])],
            'to_day_duration' => ['sometimes', 'required', Rule::in(['full_day', 'first_half', 'second_half'])],
            'status' => ['sometimes', 'required', Rule::in(['pending', 'approved', 'rejected'])],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        $leaveRecord = EmployeeLeave::findOrFail($leave);

        $fromDate = Carbon::parse($validated['from_date'] ?? $leaveRecord->from_date);
        $toDate = Carbon::parse($validated['to_date'] ?? $leaveRecord->to_date);

        if ($toDate->lt($fromDate)) {
            return response()->json(['success' => false, 'message' => 'To date must be on or after From date.'], 422);
        }

        $fromDuration = $validated['from_day_duration'] ?? $leaveRecord->from_day_duration ?? 'full_day';

        if ($fromDate->isSameDay($toDate)) {
            $toDuration = $fromDuration;
        } else {
            $toDuration = $validated['to_day_duration'] ?? $leaveRecord->to_day_duration ?? 'full_day';
        }

        try {
            $totalDays = $this->calculateLeaveDays(
                $fromDate->toDateString(), $toDate->toDateString(), $fromDuration, $toDuration
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $updateData = [
            'from_date' => $fromDate->toDateString(),
            'to_date' => $toDate->toDateString(),
            'from_day_duration' => $fromDuration,
            'to_day_duration' => $toDuration,
            'total_days' => $totalDays,
            'entered_by' => $request->user()->id,
        ];

        foreach (['leave_type', 'leave_category', 'status', 'remarks'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        // If Admin changes it to "Paid", double check the limit
        if (isset($updateData['leave_category']) && $updateData['leave_category'] === 'paid' && $leaveRecord->leave_category !== 'paid') {
            $year = $fromDate->year;
            $month = $fromDate->month;

            // Count other paid leaves in this month (excluding this current one)
            $paidLeavesThisMonth = EmployeeLeave::where('employee_id', $leaveRecord->employee_id)
                ->whereYear('from_date', $year)
                ->whereMonth('from_date', $month)
                ->where('status', 'approved')
                ->where('leave_category', 'paid')
                ->where('id', '!=', $leaveRecord->id)
                ->sum('total_days');

            if ($paidLeavesThisMonth >= 1) {
                $updateData['leave_category'] = 'unpaid';
                $updateData['remarks'] = trim(($updateData['remarks'] ?? '') . " (Auto-switched to Unpaid: 1 Paid Leave per month limit reached.)");
            }
        }

        $leaveRecord->update($updateData);

        $updatedLeave = EmployeeLeave::with(['employee.user', 'enteredBy'])->findOrFail($leaveRecord->id);

        return response()->json([
            'success' => true,
            'message' => 'Employee leave record updated successfully.',
            'data' => $updatedLeave,
        ]);
    }

    public function destroy($leave)
    {
        $leaveRecord = EmployeeLeave::findOrFail($leave);
        $leaveRecord->delete();

        return response()->json(['success' => true, 'message' => 'Employee leave record deleted successfully.']);
    }

    public function statistics(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:2100',
            'employee_id' => 'nullable|integer|exists:employees,id',
        ]);

        $month = $validated['month'] ?? now()->month;
        $year = $validated['year'] ?? now()->year;

        $query = EmployeeLeave::whereMonth('from_date', $month)->whereYear('from_date', $year);

        if (!empty($validated['employee_id'])) {
            $query->where('employee_id', $validated['employee_id']);
        }

        $total = (clone $query)->count();
        $pending = (clone $query)->where('status', 'pending')->count();
        $approved = (clone $query)->where('status', 'approved')->count();
        $rejected = (clone $query)->where('status', 'rejected')->count();

        $approvedDays = (clone $query)->where('status', 'approved')->sum('total_days');
        $paidDays = (clone $query)->where('status', 'approved')->where('leave_category', 'paid')->sum('total_days');
        $unpaidDays = (clone $query)->where('status', 'approved')->where('leave_category', 'unpaid')->sum('total_days');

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
