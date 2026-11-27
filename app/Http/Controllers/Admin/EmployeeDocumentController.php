<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeeDocumentController extends Controller
{
    /**
     * 1. DISPLAY ALL EMPLOYEE DOCUMENTS
     */
    public function index()
    {
        $documents = EmployeeDocument::with([
            'employee.user',
            'uploadedBy',
        ])
            ->latest()
            ->get();

        $records = $documents->map(function ($document) {
            $disk = Storage::disk('local');

            $fileAvailable = !empty($document->file_path)
                && $disk->exists($document->file_path);

            return [
                'id' => $document->id,
                'employee_id' => $document->employee_id,
                'document_name' => $document->document_name,
                'document_type' => $document->document_type,
                'file_path' => $document->file_path,
                'file_available' => $fileAvailable,

                'download_url' => $fileAvailable
                    ? url('/api/admin/documents/' . $document->id . '/download')
                    : null,

                'employee' => $document->employee,

                'uploaded_by' => $document->uploadedBy,

                'created_at' => $document->created_at,
                'updated_at' => $document->updated_at,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Employee documents retrieved successfully.',
            'data' => $records,
        ]);
    }

    /**
     * 2. UPLOAD EMPLOYEE DOCUMENT
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'document_name' => [
                'required',
                'string',
                'max:255',
            ],

            'document_type' => [
                'required',
                'string',
                'max:100',
            ],

            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx',
                'max:10240',
            ],
        ]);

        $employee = Employee::findOrFail(
            $validated['employee_id']
        );

        $file = $request->file('file');

        $directory = 'employee-documents/' . $employee->id;

        $filePath = $file->store($directory, 'local');

        try {
            $document = EmployeeDocument::create([
                'employee_id' => $employee->id,
                'document_name' => $validated['document_name'],
                'document_type' => $validated['document_type'],
                'file_path' => $filePath,
                'uploaded_by' => $request->user()->id,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($filePath);

            throw $e;
        }

        $document->load([
            'employee.user',
            'uploadedBy',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Employee document uploaded successfully.',
            'data' => $document,
        ], 201);
    }

    /**
     * 3. DOWNLOAD EMPLOYEE DOCUMENT
     */
    public function download($document)
    {
        $employeeDocument = EmployeeDocument::findOrFail($document);

        $disk = Storage::disk('local');

        $filePath = $employeeDocument->file_path;

        if (empty($filePath) || !$disk->exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'Document file is not available.',
            ], 404);
        }

        $extension = pathinfo(
            $filePath,
            PATHINFO_EXTENSION
        );

        $safeName = Str::slug(
            $employeeDocument->document_name ?: 'employee-document'
        );

        $downloadName = $safeName .
            ($extension ? '.' . $extension : '');

        return $disk->download($filePath, $downloadName, [
            'Content-Type' => $disk->mimeType($filePath)
                ?: 'application/octet-stream',

            'X-Content-Type-Options' => 'nosniff',

            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * 4. DELETE EMPLOYEE DOCUMENT
     */
    public function destroy($document)
    {
        $employeeDocument = EmployeeDocument::findOrFail($document);

        $filePath = $employeeDocument->file_path;

        // Delete database record.
        $employeeDocument->delete();

        // Delete stored file.
        if (!empty($filePath)) {
            Storage::disk('local')->delete($filePath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Employee document deleted successfully.',
        ]);
    }
}
