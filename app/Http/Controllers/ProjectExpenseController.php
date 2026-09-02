<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProjectExpenseController extends Controller
{
    public function index($projectId)
    {
        $project = Project::with('expenses')->findOrFail($projectId);
        return response()->json([
            'success' => true,
            'expenses' => $project->expenses,
            'total_expense' => $project->total_expense,
            'balance_amount' => $project->balance_amount
        ]);
    }

    public function store(Request $request, $projectId)
    {
        $validator = Validator::make($request->all(), [
            'expense_title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'nullable|date',
            'category' => 'nullable|string|max:255',
            'sub_category' => 'nullable|string|max:255',
            'vendor_name' => 'nullable|string|max:255',
            'vendor_contact' => 'nullable|string|max:255',
            'bill_no' => 'nullable|string|max:255',
            'bill_date' => 'nullable|date',
            'bill_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'payment_status' => 'nullable|in:pending,paid,partial',
            'payment_date' => 'nullable|date',
            'payment_reference' => 'nullable|string|max:255',
            'payment_mode' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $project = Project::findOrFail($projectId);

        // Prepare data array
        $data = [
            'project_id' => $projectId,
            'expense_title' => $request->expense_title,
            'amount' => $request->amount,
            'description' => $request->description ?? '',
            'expense_date' => $request->expense_date,
            'category' => $request->category,
            'sub_category' => $request->sub_category,
            'vendor_name' => $request->vendor_name,
            'vendor_contact' => $request->vendor_contact,
            'bill_no' => $request->bill_no,
            'bill_date' => $request->bill_date,
            'payment_status' => $request->payment_status ?? 'pending',
            'payment_date' => $request->payment_date,
            'payment_reference' => $request->payment_reference,
            'payment_mode' => $request->payment_mode,
            'remarks' => $request->remarks
        ];

        // Handle file upload
        if ($request->hasFile('bill_file')) {
            $file = $request->file('bill_file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('project_expenses', $fileName, 'public');
            $data['bill_file'] = $path;
        }

        $expense = ProjectExpense::create($data);

        // Update project financials - FIX: Use the correct method name
        $project->updateFinancials();

        return response()->json([
            'success' => true,
            'message' => 'Expense added successfully',
            'expense' => $expense,
            'total_expense' => $project->total_expense,
            'balance_amount' => $project->balance_amount
        ]);
    }

    public function show($projectId, $expenseId)
    {
        $expense = ProjectExpense::where('project_id', $projectId)->findOrFail($expenseId);
        return response()->json([
            'success' => true,
            'expense' => $expense
        ]);
    }

    public function update(Request $request, $projectId, $expenseId)
    {
        $validator = Validator::make($request->all(), [
            'expense_title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'nullable|date',
            'category' => 'nullable|string|max:255',
            'sub_category' => 'nullable|string|max:255',
            'vendor_name' => 'nullable|string|max:255',
            'vendor_contact' => 'nullable|string|max:255',
            'bill_no' => 'nullable|string|max:255',
            'bill_date' => 'nullable|date',
            'bill_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'payment_status' => 'nullable|in:pending,paid,partial',
            'payment_date' => 'nullable|date',
            'payment_reference' => 'nullable|string|max:255',
            'payment_mode' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $expense = ProjectExpense::where('project_id', $projectId)->findOrFail($expenseId);

        // Prepare data array
        $data = [
            'expense_title' => $request->expense_title,
            'amount' => $request->amount,
            'description' => $request->description ?? '',
            'expense_date' => $request->expense_date,
            'category' => $request->category,
            'sub_category' => $request->sub_category,
            'vendor_name' => $request->vendor_name,
            'vendor_contact' => $request->vendor_contact,
            'bill_no' => $request->bill_no,
            'bill_date' => $request->bill_date,
            'payment_status' => $request->payment_status ?? 'pending',
            'payment_date' => $request->payment_date,
            'payment_reference' => $request->payment_reference,
            'payment_mode' => $request->payment_mode,
            'remarks' => $request->remarks
        ];

        // Handle file upload
        if ($request->hasFile('bill_file')) {
            // Delete old file
            if ($expense->bill_file) {
                Storage::disk('public')->delete($expense->bill_file);
            }

            $file = $request->file('bill_file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('project_expenses', $fileName, 'public');
            $data['bill_file'] = $path;
        }

        $expense->update($data);

        // Get the project and update financials - FIX: Use the correct method name
        $project = Project::find($projectId);
        if ($project) {
            $project->updateFinancials();
        }

        return response()->json([
            'success' => true,
            'message' => 'Expense updated successfully',
            'expense' => $expense,
            'total_expense' => $project ? $project->total_expense : 0,
            'balance_amount' => $project ? $project->balance_amount : 0
        ]);
    }

    public function destroy($projectId, $expenseId)
    {
        $expense = ProjectExpense::where('project_id', $projectId)->findOrFail($expenseId);

        // Delete file
        if ($expense->bill_file) {
            Storage::disk('public')->delete($expense->bill_file);
        }

        $expense->delete();

        // Get the project and update financials - FIX: Use the correct method name
        $project = Project::find($projectId);
        if ($project) {
            $project->updateFinancials();
        }

        return response()->json([
            'success' => true,
            'message' => 'Expense deleted successfully',
            'total_expense' => $project ? $project->total_expense : 0,
            'balance_amount' => $project ? $project->balance_amount : 0
        ]);
    }
}
