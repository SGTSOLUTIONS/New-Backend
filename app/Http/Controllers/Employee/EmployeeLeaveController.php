<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeeLeaveController extends Controller
{
    /**
     * Display logged-in employee leave history.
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

        $leaves = $employee->leaves()
            ->orderByDesc('created_at')
            ->get();

        $approvedLeaves = $leaves->where('status', 'approved');

        $summary = [
            'total' => $leaves->count(),

            'pending' => $leaves->where('status', 'pending')->count(),

            'approved' => $approvedLeaves->count(),

            'rejected' => $leaves->where('status', 'rejected')->count(),

            'approved_days' => $approvedLeaves->sum('total_days'),

            // Only approved leave days are counted here.
            'paid_leave_days' => $approvedLeaves
                ->where('leave_category', 'paid')
                ->sum('total_days'),

            'unpaid_leave_days' => $approvedLeaves
                ->where('leave_category', 'unpaid')
                ->sum('total_days'),
        ];

        $leaveRecords = $leaves->map(function ($leave) {
            return [
                'id' => $leave->id,

                'leave_type' => $leave->leave_type,

                'leave_category' => $leave->leave_category,

                'start_date' => $leave->from_date?->format('Y-m-d'),

                'end_date' => $leave->to_date?->format('Y-m-d'),

                'from_date' => $leave->from_date?->format('Y-m-d'),

                'to_date' => $leave->to_date?->format('Y-m-d'),

                'total_days' => $leave->total_days,

                'status' => $leave->status,

                'remarks' => $leave->remarks,

                'applied_on' => $leave->created_at?->format('Y-m-d'),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Leave records retrieved successfully.',

            'data' => [
                'summary' => $summary,
                'leaves' => $leaveRecords,
            ],
        ]);
    }

    /**
     * Submit a new leave application.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'max:100'],

            'start_date' => ['required', 'date'],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],

            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee record not found.',
            ], 404);
        }

        $fromDate = Carbon::parse($validated['start_date'])->startOfDay();

        $toDate = Carbon::parse($validated['end_date'])->startOfDay();

        // Prevent overlapping pending or approved leave applications.
        $overlap = $employee->leaves()
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('from_date', '<=', $toDate->toDateString())
            ->whereDate('to_date', '>=', $fromDate->toDateString())
            ->exists();

        if ($overlap) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a pending or approved leave application for these dates.',
            ], 422);
        }

        // Inclusive calendar-day calculation.
        $totalDays = $fromDate->diffInDays($toDate) + 1;

        $leave = DB::transaction(function () use (
            $employee,
            $request,
            $validated,
            $fromDate,
            $toDate,
            $totalDays
        ) {
            return $employee->leaves()->create([
                'leave_type' => $validated['leave_type'],

                // Admin will assign paid/unpaid classification.
                'leave_category' => null,

                'from_date' => $fromDate->toDateString(),

                'to_date' => $toDate->toDateString(),

                'total_days' => $totalDays,

                'status' => 'pending',

                'remarks' => $validated['remarks'] ?? null,

                'entered_by' => $request->user()->id,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Leave application submitted successfully.',

            'data' => [
                'id' => $leave->id,

                'leave_type' => $leave->leave_type,

                'leave_category' => $leave->leave_category,

                'start_date' => $fromDate->toDateString(),

                'end_date' => $toDate->toDateString(),

                'total_days' => $leave->total_days,

                'status' => $leave->status,

                'remarks' => $leave->remarks,
            ],
        ], 201);
    }
}
