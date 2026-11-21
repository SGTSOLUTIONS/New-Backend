<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeeDocumentController extends Controller
{
    /**
     * Display documents belonging to the logged-in employee.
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

        $documents = $employee->documents()
            ->latest()
            ->get();

        $records = $documents->map(function ($document) {

            $fileAvailable = !empty($document->file_path)
                && Storage::disk('local')->exists($document->file_path);

            return [
                'id' => $document->id,
                'title' => $document->document_name,
                'name' => $document->document_name,
                'category' => $document->document_type,
                'document_type' => $document->document_type,
                'file_name' => $fileAvailable
                    ? basename($document->file_path)
                    : null,
                'file_available' => $fileAvailable,
                'status' => $fileAvailable ? 'available' : 'not_available',
                'uploaded_at' => $document->created_at?->format('Y-m-d'),
                'download_url' => $fileAvailable
                    ? url('/api/employee/documents/' . $document->id . '/download')
                    : null,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Employee documents retrieved successfully.',
            'data' => [
                'total_documents' => $records->count(),
                'documents' => $records,
            ],
        ]);
    }


    /**
     * Download an employee document securely.
     */
    public function download(Request $request, $document)
    {
        $employee = $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Employee record not found.',
            ], 404);
        }

        // Find document only within the logged-in employee's records.
        $employeeDocument = $employee->documents()
            ->whereKey($document)
            ->first();

        if (!$employeeDocument) {
            return response()->json([
                'success' => false,
                'message' => 'Document not found.',
            ], 404);
        }

        $disk = Storage::disk('local');
        $filePath = $employeeDocument->file_path;

        if (empty($filePath) || !$disk->exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'Document file is not available.',
            ], 404);
        }

        $extension = pathinfo($filePath, PATHINFO_EXTENSION);

        $safeName = Str::slug(
            $employeeDocument->document_name ?: 'employee-document'
        );

        $downloadName = $safeName . ($extension ? '.' . $extension : '');

        return $disk->download($filePath, $downloadName, [
            'Content-Type' => $disk->mimeType($filePath)
                ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
