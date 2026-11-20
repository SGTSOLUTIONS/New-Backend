<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\EmployeePayslip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeePayslipDownloadController extends Controller
{
    public function download(Request $request, EmployeePayslip $payslip)
    {
        // Get the logged-in user's employee profile
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee profile not found.',
            ], 404);
        }

        // Ensure the payslip belongs to this employee
        if ((int) $payslip->employee_id !== (int) $employee->id) {
            return response()->json([
                'success' => false,
                'message' => 'Payslip not found.',
            ], 404);
        }

        // Ensure the PDF exists in private storage
        $disk = Storage::disk('local');

        if (!$payslip->file_path || !$disk->exists($payslip->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Payslip PDF file not found.',
            ], 404);
        }

        // Generate a safe download filename
        $filename = sprintf(
            'Payslip-%04d-%02d.pdf',
            $payslip->year,
            $payslip->month
        );

        return $disk->download(
            $payslip->file_path,
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }
}
