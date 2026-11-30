<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class EmployeeHolidayController extends Controller
{
    /**
     * Get company holidays for a selected year.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);

        $holidays = DB::table('company_holidays')
            ->whereYear('holiday_date', $year)
            ->orderBy('holiday_date')
            ->get();

        $holidayRecords = $holidays->map(function ($holiday) {
            $date = Carbon::parse($holiday->holiday_date);

            // Database values: public, company, optional.
            $rawType = strtolower(trim((string) ($holiday->holiday_type ?? 'public')));

            $category = match ($rawType) {
                'company', 'company holiday' => 'Company Holiday',
                'optional', 'optional holiday' => 'Optional Holiday',
                'public', 'public holiday' => 'Public Holiday',
                default => 'Public Holiday',
            };

            return [
                'id' => $holiday->id,
                'title' => $holiday->holiday_name,
                'name' => $holiday->holiday_name,
                'date' => $date->format('Y-m-d'),
                'day' => $date->format('l'),

                // Keep the stored value available to clients if needed.
                'type' => $rawType,

                // Display-ready category used by the employee dashboard.
                'category' => $category,

                'description' => $holiday->description ?? null,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Holiday list retrieved successfully.',
            'data' => [
                'year' => $year,
                'total_holidays' => $holidayRecords->count(),
                'holidays' => $holidayRecords,
            ],
        ]);
    }
}
