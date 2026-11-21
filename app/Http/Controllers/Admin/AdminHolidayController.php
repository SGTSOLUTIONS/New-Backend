<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class AdminHolidayController extends Controller
{
    /**
     * Display all company holidays.
     * GET /api/admin/holidays
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $query = DB::table('company_holidays')
            ->orderBy('holiday_date');

        if (!empty($validated['year'])) {
            $query->whereYear('holiday_date', $validated['year']);
        }

        $holidays = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Holidays retrieved successfully.',
            'data' => $holidays,
        ]);
    }


    /**
     * Store a new company holiday.
     * POST /api/admin/holidays
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'holiday_name' => ['required', 'string', 'max:255'],
            'holiday_date' => ['required', 'date'],
            'holiday_type' => [
                'required',
                'in:public,company,optional',
            ],
            'description' => ['nullable', 'string'],
        ]);

        // Check unique holiday date.
        $dateExists = DB::table('company_holidays')
            ->whereDate('holiday_date', $validated['holiday_date'])
            ->exists();

        if ($dateExists) {
            throw ValidationException::withMessages([
                'holiday_date' => [
                    'A holiday already exists on this date.',
                ],
            ]);
        }

        try {
            $id = DB::table('company_holidays')->insertGetId([
                'holiday_name' => $validated['holiday_name'],
                'holiday_date' => $validated['holiday_date'],
                'holiday_type' => $validated['holiday_type'],
                'description' => $validated['description'] ?? null,

                // Logged-in Admin or Leader ID.
                'created_by' => $request->user()->id,

                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            // Handles simultaneous duplicate-date submissions.
            if ($this->isUniqueConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'holiday_date' => [
                        'A holiday already exists on this date.',
                    ],
                ]);
            }

            throw $exception;
        }

        $holiday = DB::table('company_holidays')
            ->where('id', $id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Holiday added successfully.',
            'data' => $holiday,
        ], 201);
    }


    /**
     * Display one company holiday.
     * GET /api/admin/holidays/{id}
     */
    public function show(string $id)
    {
        $holiday = DB::table('company_holidays')
            ->where('id', $id)
            ->first();

        if (!$holiday) {
            return response()->json([
                'success' => false,
                'message' => 'Holiday not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Holiday retrieved successfully.',
            'data' => $holiday,
        ]);
    }


    /**
     * Update an existing holiday.
     * PUT /api/admin/holidays/{id}
     */
    public function update(Request $request, string $id)
    {
        $holiday = DB::table('company_holidays')
            ->where('id', $id)
            ->first();

        if (!$holiday) {
            return response()->json([
                'success' => false,
                'message' => 'Holiday not found.',
            ], 404);
        }

        $validated = $request->validate([
            'holiday_name' => ['required', 'string', 'max:255'],
            'holiday_date' => ['required', 'date'],
            'holiday_type' => [
                'required',
                'in:public,company,optional',
            ],
            'description' => ['nullable', 'string'],
        ]);

        // Ignore the current holiday while checking the date.
        $dateExists = DB::table('company_holidays')
            ->whereDate('holiday_date', $validated['holiday_date'])
            ->where('id', '!=', $id)
            ->exists();

        if ($dateExists) {
            throw ValidationException::withMessages([
                'holiday_date' => [
                    'Another holiday already exists on this date.',
                ],
            ]);
        }

        try {
            DB::table('company_holidays')
                ->where('id', $id)
                ->update([
                    'holiday_name' => $validated['holiday_name'],
                    'holiday_date' => $validated['holiday_date'],
                    'holiday_type' => $validated['holiday_type'],
                    'description' => $validated['description'] ?? null,

                    // Do not modify created_by during updates.

                    'updated_at' => now(),
                ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'holiday_date' => [
                        'Another holiday already exists on this date.',
                    ],
                ]);
            }

            throw $exception;
        }

        $updatedHoliday = DB::table('company_holidays')
            ->where('id', $id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Holiday updated successfully.',
            'data' => $updatedHoliday,
        ]);
    }


    /**
     * Delete a company holiday.
     * DELETE /api/admin/holidays/{id}
     */
    public function destroy(string $id)
    {
        $holiday = DB::table('company_holidays')
            ->where('id', $id)
            ->first();

        if (!$holiday) {
            return response()->json([
                'success' => false,
                'message' => 'Holiday not found.',
            ], 404);
        }

        DB::table('company_holidays')
            ->where('id', $id)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Holiday deleted successfully.',
        ]);
    }


    /**
     * Detect a database unique constraint violation.
     */
    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $errorCode = $exception->errorInfo[1] ?? null;
        $sqlState = $exception->errorInfo[0] ?? null;

        // MySQL: 1062, SQLite: 19, PostgreSQL: 23505.
        return in_array($errorCode, [19, 1062], true)
            || $sqlState === '23505';
    }
}
