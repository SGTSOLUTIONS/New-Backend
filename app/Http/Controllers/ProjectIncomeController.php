<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectIncome;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProjectIncomeController extends Controller
{
    public function index($projectId)
    {
        $project = Project::with('incomes')->findOrFail($projectId);
        return response()->json([
            'success' => true,
            'incomes' => $project->incomes,
            'total_income' => $project->total_income,
            'balance_amount' => $project->balance_amount
        ]);
    }

    public function store(Request $request, $projectId)
    {
        $validator = Validator::make($request->all(), [
            'income_title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'income_date' => 'nullable|date',
            'invoice_no' => 'nullable|string|max:255',
            'invoice_date' => 'nullable|date',
            'invoice_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'payment_status' => 'nullable|in:pending,paid,partial,overdue',
            'payment_date' => 'nullable|date',
            'payment_reference' => 'nullable|string|max:255',
            'payment_mode' => 'nullable|string|max:255',
            'received_from' => 'nullable|string|max:255',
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

        $data = [
            'project_id' => $projectId,
            'income_title' => $request->income_title,
            'amount' => $request->amount,
            'description' => $request->description ?? '',
            'income_date' => $request->income_date,
            'invoice_no' => $request->invoice_no,
            'invoice_date' => $request->invoice_date,
            'payment_status' => $request->payment_status ?? 'pending',
            'payment_date' => $request->payment_date,
            'payment_reference' => $request->payment_reference,
            'payment_mode' => $request->payment_mode,
            'received_from' => $request->received_from,
            'remarks' => $request->remarks
        ];

        if ($request->hasFile('invoice_file')) {
            $file = $request->file('invoice_file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('project_incomes', $fileName, 'public');
            $data['invoice_file'] = $path;
        }

        $income = ProjectIncome::create($data);

        // Update project financials - FIX: Use the correct method name
        $project->updateFinancials();

        return response()->json([
            'success' => true,
            'message' => 'Income added successfully',
            'income' => $income,
            'total_income' => $project->total_income,
            'balance_amount' => $project->balance_amount
        ]);
    }

    public function show($projectId, $incomeId)
    {
        $income = ProjectIncome::where('project_id', $projectId)->findOrFail($incomeId);
        return response()->json([
            'success' => true,
            'income' => $income
        ]);
    }

    public function update(Request $request, $projectId, $incomeId)
    {
        $validator = Validator::make($request->all(), [
            'income_title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'income_date' => 'nullable|date',
            'invoice_no' => 'nullable|string|max:255',
            'invoice_date' => 'nullable|date',
            'invoice_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'payment_status' => 'nullable|in:pending,paid,partial,overdue',
            'payment_date' => 'nullable|date',
            'payment_reference' => 'nullable|string|max:255',
            'payment_mode' => 'nullable|string|max:255',
            'received_from' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $income = ProjectIncome::where('project_id', $projectId)->findOrFail($incomeId);

        $data = [
            'income_title' => $request->income_title,
            'amount' => $request->amount,
            'description' => $request->description ?? '',
            'income_date' => $request->income_date,
            'invoice_no' => $request->invoice_no,
            'invoice_date' => $request->invoice_date,
            'payment_status' => $request->payment_status ?? 'pending',
            'payment_date' => $request->payment_date,
            'payment_reference' => $request->payment_reference,
            'payment_mode' => $request->payment_mode,
            'received_from' => $request->received_from,
            'remarks' => $request->remarks
        ];

        if ($request->hasFile('invoice_file')) {
            if ($income->invoice_file) {
                Storage::disk('public')->delete($income->invoice_file);
            }

            $file = $request->file('invoice_file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('project_incomes', $fileName, 'public');
            $data['invoice_file'] = $path;
        }

        $income->update($data);

        $project = Project::find($projectId);
        if ($project) {
            $project->updateFinancials();
        }

        return response()->json([
            'success' => true,
            'message' => 'Income updated successfully',
            'income' => $income,
            'total_income' => $project ? $project->total_income : 0,
            'balance_amount' => $project ? $project->balance_amount : 0
        ]);
    }

    public function destroy($projectId, $incomeId)
    {
        $income = ProjectIncome::where('project_id', $projectId)->findOrFail($incomeId);

        if ($income->invoice_file) {
            Storage::disk('public')->delete($income->invoice_file);
        }

        $income->delete();

        $project = Project::find($projectId);
        if ($project) {
            $project->updateFinancials();
        }

        return response()->json([
            'success' => true,
            'message' => 'Income deleted successfully',
            'total_income' => $project ? $project->total_income : 0,
            'balance_amount' => $project ? $project->balance_amount : 0
        ]);
    }
}
