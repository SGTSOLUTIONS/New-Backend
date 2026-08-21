<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    // ==========================================
    // CREATE PROJECT
    // ==========================================
    public function projectStore(Request $request)
    {
        // Validation
        $validated = $request->validate([
            'project_code' => 'nullable|string|max:255',
            'project_name' => 'required|string|max:255',
            'project_profile' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',

            'total_amount' => 'nullable|numeric',
            'total_income' => 'nullable|numeric',
            'total_expense' => 'nullable|numeric',
            'balance_amount' => 'nullable|numeric',

            'work_order_no' => 'nullable|string|max:255',
            'work_order_date' => 'nullable|date',
            'work_order_amount' => 'nullable|numeric',
            'work_order_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'pre_invoice_no' => 'nullable|string|max:255',
            'pre_invoice_date' => 'nullable|date',
            'pre_invoice_amount' => 'nullable|numeric',
            'pre_invoice_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'start_date' => 'nullable|date',
            'expected_end_date' => 'nullable|date',
            'actual_end_date' => 'nullable|date',

            'work_completed_percentage' => 'nullable|numeric|min:0|max:100',
            'work_completed_details' => 'nullable|string',

            'status' => 'nullable|string|max:100',
            'remarks' => 'nullable|string',
        ]);

        // Work Order File
        if ($request->hasFile('work_order_file')) {
            $file = $request->file('work_order_file');
            $fileName = time() . '_work_order_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/projects/work-orders'), $fileName);
            $validated['work_order_file'] = 'uploads/projects/work-orders/' . $fileName;
        }

        // Pre Invoice File
        if ($request->hasFile('pre_invoice_file')) {
            $file = $request->file('pre_invoice_file');
            $fileName = time() . '_pre_invoice_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/projects/invoices'), $fileName);
            $validated['pre_invoice_file'] = 'uploads/projects/invoices/' . $fileName;
        }

        // Create Project
        $project = Project::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Project created successfully',
            'project' => $project,
        ], 201);
    }

    // ==========================================
    // GET ALL PROJECTS
    // ==========================================
    public function projectIndex()
    {
        $projects = Project::latest()->get();

        return response()->json([
            'success' => true,
            'projects' => $projects,
        ], 200);
    }

    // ==========================================
    // GET SINGLE PROJECT
    // ==========================================
    public function projectShow($id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'project' => $project,
        ], 200);
    }

    // ==========================================
    // UPDATE PROJECT
    // ==========================================
    public function projectUpdate(Request $request, $id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found'
            ], 404);
        }

        // Validation
        $validated = $request->validate([
            'project_code' => 'nullable|string|max:255',
            'project_name' => 'required|string|max:255',
            'project_profile' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',

            'total_amount' => 'nullable|numeric',
            'total_income' => 'nullable|numeric',
            'total_expense' => 'nullable|numeric',
            'balance_amount' => 'nullable|numeric',

            'work_order_no' => 'nullable|string|max:255',
            'work_order_date' => 'nullable|date',
            'work_order_amount' => 'nullable|numeric',
            'work_order_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'pre_invoice_no' => 'nullable|string|max:255',
            'pre_invoice_date' => 'nullable|date',
            'pre_invoice_amount' => 'nullable|numeric',
            'pre_invoice_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'start_date' => 'nullable|date',
            'expected_end_date' => 'nullable|date',
            'actual_end_date' => 'nullable|date',

            'work_completed_percentage' => 'nullable|numeric|min:0|max:100',
            'work_completed_details' => 'nullable|string',

            'status' => 'nullable|string|max:100',
            'remarks' => 'nullable|string',
        ]);

        // Work Order File
        if ($request->hasFile('work_order_file')) {
            // Delete old file if exists
            if ($project->work_order_file && file_exists(public_path($project->work_order_file))) {
                unlink(public_path($project->work_order_file));
            }

            $file = $request->file('work_order_file');
            $fileName = time() . '_work_order_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/projects/work-orders'), $fileName);
            $validated['work_order_file'] = 'uploads/projects/work-orders/' . $fileName;
        }

        // Pre Invoice File
        if ($request->hasFile('pre_invoice_file')) {
            // Delete old file if exists
            if ($project->pre_invoice_file && file_exists(public_path($project->pre_invoice_file))) {
                unlink(public_path($project->pre_invoice_file));
            }

            $file = $request->file('pre_invoice_file');
            $fileName = time() . '_pre_invoice_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/projects/invoices'), $fileName);
            $validated['pre_invoice_file'] = 'uploads/projects/invoices/' . $fileName;
        }

        // Update Project
        $project->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Project updated successfully',
            'project' => $project->fresh(),
        ], 200);
    }

    // ==========================================
    // DELETE PROJECT
    // ==========================================
    public function projectDestroy($id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found'
            ], 404);
        }

        // Delete files if they exist
        if ($project->work_order_file && file_exists(public_path($project->work_order_file))) {
            unlink(public_path($project->work_order_file));
        }
        if ($project->pre_invoice_file && file_exists(public_path($project->pre_invoice_file))) {
            unlink(public_path($project->pre_invoice_file));
        }

        $project->delete();

        return response()->json([
            'success' => true,
            'message' => 'Project deleted successfully'
        ], 200);
    }
}
