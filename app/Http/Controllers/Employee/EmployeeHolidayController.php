<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        // Retrieve holidays for the selected year.
        $holidays = DB::table('company_holidays')
            ->whereYear('holiday_date', $year)
            ->orderBy('holiday_date')
            ->get();

        $holidayRecords = $holidays->map(function ($holiday) {
            $date = \Illuminate\Support\Carbon::parse(
                $holiday->holiday_date
            );

            return [
                'id' => $holiday->id,
                'title' => $holiday->holiday_name,
                'name' => $holiday->holiday_name,
                'date' => $date->format('Y-m-d'),
                'day' => $date->format('l'),
                'type' => $holiday->holiday_type ?? 'Public Holiday',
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
