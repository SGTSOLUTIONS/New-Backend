<?php
// app/Http/Controllers/Api/ProjectExpenseController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProjectExpenseController extends Controller
{
    /**
     * Store a newly created expense
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'project_id' => 'required|exists:projects,id',
            'expense_category' => 'required|string',
            'expense_date' => 'required|date',
            'expense_amount' => 'required|numeric|min:0',
            'expense_type' => 'nullable|in:direct,indirect,overhead',
            'vendor_name' => 'nullable|string|max:255',
            'bill_no' => 'nullable|string|max:255',
            'bill_date' => 'nullable|date',
            'bill_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'payment_status' => 'nullable|in:paid,partial,unpaid',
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
        if ($request->hasFile('bill_file')) {
            $file = $request->file('bill_file');
            $filename = time() . '_bill_' . ($request->bill_no ?? 'expense') . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('project_expenses', $filename, 'public');
            $data['bill_file'] = $path;
        }

        $expense = ProjectExpense::create($data);

        // Update project totals
        $project = Project::find($request->project_id);
        if ($project) {
            $project->updateProjectTotals();
        }

        return response()->json([
            'success' => true,
            'message' => 'Expense created successfully',
            'expense' => $expense
        ], 201);
    }

    /**
     * Display expenses for a project
     */
    public function index($projectId)
    {
        $project = Project::find($projectId);
        if (!$project) {
            return response()->json([
                'message' => 'Project not found'
            ], 404);
        }

        $expenses = ProjectExpense::where('project_id', $projectId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Add full file URLs
        $expenses->each(function ($expense) {
            $expense->file_url = $expense->bill_file_url;
        });

        return response()->json([
            'expenses' => $expenses
        ]);
    }

    /**
     * Update the specified expense
     */
    public function update(Request $request, $id)
    {
        $expense = ProjectExpense::find($id);
        if (!$expense) {
            return response()->json([
                'message' => 'Expense not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'expense_category' => 'nullable|string',
            'expense_date' => 'nullable|date',
            'expense_amount' => 'nullable|numeric|min:0',
            'expense_type' => 'nullable|in:direct,indirect,overhead',
            'vendor_name' => 'nullable|string|max:255',
            'bill_no' => 'nullable|string|max:255',
            'bill_date' => 'nullable|date',
            'bill_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'payment_status' => 'nullable|in:paid,partial,unpaid',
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
        if ($request->hasFile('bill_file')) {
            // Delete old file if exists
            if ($expense->bill_file && Storage::disk('public')->exists($expense->bill_file)) {
                Storage::disk('public')->delete($expense->bill_file);
            }

            $file = $request->file('bill_file');
            $filename = time() . '_bill_' . ($request->bill_no ?? $expense->bill_no ?? 'expense') . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('project_expenses', $filename, 'public');
            $data['bill_file'] = $path;
        }

        $expense->update($data);

        // Update project totals
        if ($expense->project) {
            $expense->project->updateProjectTotals();
        }

        return response()->json([
            'success' => true,
            'message' => 'Expense updated successfully',
            'expense' => $expense
        ]);
    }

    /**
     * Remove the specified expense
     */
    public function destroy($id)
    {
        $expense = ProjectExpense::find($id);
        if (!$expense) {
            return response()->json([
                'message' => 'Expense not found'
            ], 404);
        }

        // Delete file if exists
        if ($expense->bill_file && Storage::disk('public')->exists($expense->bill_file)) {
            Storage::disk('public')->delete($expense->bill_file);
        }

        $expense->delete();

        // Update project totals
        if ($expense->project) {
            $expense->project->updateProjectTotals();
        }

        return response()->json([
            'success' => true,
            'message' => 'Expense deleted successfully',
            'id' => $id
        ]);
    }

    /**
     * Download bill file
     */
    public function downloadFile($id)
    {
        $expense = ProjectExpense::find($id);
        if (!$expense || !$expense->bill_file) {
            return response()->json([
                'message' => 'File not found'
            ], 404);
        }

        if (!Storage::disk('public')->exists($expense->bill_file)) {
            return response()->json([
                'message' => 'File not found'
            ], 404);
        }

        return Storage::disk('public')->download($expense->bill_file);
    }
}
