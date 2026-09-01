<?php
// app/Http/Controllers/Api/ProjectInvoiceController.php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProjectInvoiceController extends Controller
{
    /**
     * Store a newly created invoice
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'project_id' => 'required|exists:projects,id',
            'invoice_no' => 'required|string|unique:project_invoices,invoice_no',
            'invoice_date' => 'required|date',
            'invoice_amount' => 'required|numeric|min:0',
            'received_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|in:paid,partial,unpaid',
            'invoice_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120', // 5MB max
            'description' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();

        // Handle file upload
        if ($request->hasFile('invoice_file')) {
            $file = $request->file('invoice_file');
            $filename = time() . '_invoice_' . $request->invoice_no . '.' . $file->getClientOriginalExtension();

            // Store in public disk
            $path = $file->storeAs('project_invoices', $filename, 'public');
            $data['invoice_file'] = $path;
        }

        // Calculate pending amount if not provided
        if (!isset($data['pending_amount'])) {
            $data['pending_amount'] = $data['invoice_amount'] - ($data['received_amount'] ?? 0);
        }

        $invoice = ProjectInvoice::create($data);

        // Update project totals
        $project = Project::find($request->project_id);
        if ($project) {
            $project->updateProjectTotals();
        }

        return response()->json([
            'success' => true,
            'message' => 'Invoice created successfully',
            'invoice' => $invoice
        ], 201);
    }

    /**
     * Display invoices for a project
     */
    public function index($projectId)
    {
        $project = Project::find($projectId);
        if (!$project) {
            return response()->json([
                'message' => 'Project not found'
            ], 404);
        }

        $invoices = ProjectInvoice::where('project_id', $projectId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Add full file URLs
        $invoices->each(function ($invoice) {
            $invoice->file_url = $invoice->invoice_file_url;
        });

        return response()->json([
            'invoices' => $invoices
        ]);
    }

    /**
     * Update the specified invoice
     */
    public function update(Request $request, $id)
    {
        $invoice = ProjectInvoice::find($id);
        if (!$invoice) {
            return response()->json([
                'message' => 'Invoice not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'invoice_no' => 'nullable|string|unique:project_invoices,invoice_no,' . $id,
            'invoice_date' => 'nullable|date',
            'invoice_amount' => 'nullable|numeric|min:0',
            'received_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|in:paid,partial,unpaid',
            'invoice_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();

        // Handle file upload
        if ($request->hasFile('invoice_file')) {
            // Delete old file if exists
            if ($invoice->invoice_file && Storage::disk('public')->exists($invoice->invoice_file)) {
                Storage::disk('public')->delete($invoice->invoice_file);
            }

            $file = $request->file('invoice_file');
            $filename = time() . '_invoice_' . ($request->invoice_no ?? $invoice->invoice_no) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('project_invoices', $filename, 'public');
            $data['invoice_file'] = $path;
        }

        // Calculate pending amount
        $invoiceAmount = $data['invoice_amount'] ?? $invoice->invoice_amount;
        $receivedAmount = $data['received_amount'] ?? $invoice->received_amount;
        $data['pending_amount'] = $invoiceAmount - $receivedAmount;

        $invoice->update($data);

        // Update project totals
        if ($invoice->project) {
            $invoice->project->updateProjectTotals();
        }

        return response()->json([
            'success' => true,
            'message' => 'Invoice updated successfully',
            'invoice' => $invoice
        ]);
    }

    /**
     * Remove the specified invoice
     */
    public function destroy($id)
    {
        $invoice = ProjectInvoice::find($id);
        if (!$invoice) {
            return response()->json([
                'message' => 'Invoice not found'
            ], 404);
        }

        // Delete file if exists
        if ($invoice->invoice_file && Storage::disk('public')->exists($invoice->invoice_file)) {
            Storage::disk('public')->delete($invoice->invoice_file);
        }

        $invoice->delete();

        // Update project totals
        if ($invoice->project) {
            $invoice->project->updateProjectTotals();
        }

        return response()->json([
            'success' => true,
            'message' => 'Invoice deleted successfully',
            'id' => $id
        ]);
    }

    /**
     * Download invoice file
     */
    public function downloadFile($id)
    {
        $invoice = ProjectInvoice::find($id);
        if (!$invoice || !$invoice->invoice_file) {
            return response()->json([
                'message' => 'File not found'
            ], 404);
        }

        if (!Storage::disk('public')->exists($invoice->invoice_file)) {
            return response()->json([
                'message' => 'File not found'
            ], 404);
        }

        return Storage::disk('public')->download($invoice->invoice_file);
    }
}
