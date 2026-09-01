<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    // ============================================================
    // CREATE
    // ============================================================

    public function projectStore(Request $request)
    {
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

            'work_order_file' =>
                'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'pre_invoice_no' => 'nullable|string|max:255',

            'pre_invoice_date' => 'nullable|date',

            'pre_invoice_amount' => 'nullable|numeric',

            'pre_invoice_file' =>
                'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'start_date' => 'nullable|date',

            'expected_end_date' => 'nullable|date',

            'actual_end_date' => 'nullable|date',

            'work_completed_percentage' =>
                'nullable|numeric|min:0|max:100',

            'work_completed_details' => 'nullable|string',

            'status' => 'nullable|string|max:100',

            'remarks' => 'nullable|string',

        ]);


        // ========================================================
        // WORK ORDER FILE
        // ========================================================

        if ($request->hasFile('work_order_file')) {

            $file =
                $request->file(
                    'work_order_file'
                );


            $fileName =
                time() .
                '_work_order_' .
                preg_replace(
                    '/[^A-Za-z0-9\.\-_]/',
                    '_',
                    $file->getClientOriginalName()
                );


            $directory =
                public_path(
                    'uploads/projects/work-orders'
                );


            if (!is_dir($directory)) {

                mkdir(
                    $directory,
                    0755,
                    true
                );
            }


            $file->move(
                $directory,
                $fileName
            );


            $validated['work_order_file'] =
                'uploads/projects/work-orders/' .
                $fileName;
        }


        // ========================================================
        // PRE INVOICE FILE
        // ========================================================

        if ($request->hasFile('pre_invoice_file')) {

            $file =
                $request->file(
                    'pre_invoice_file'
                );


            $fileName =
                time() .
                '_pre_invoice_' .
                preg_replace(
                    '/[^A-Za-z0-9\.\-_]/',
                    '_',
                    $file->getClientOriginalName()
                );


            $directory =
                public_path(
                    'uploads/projects/invoices'
                );


            if (!is_dir($directory)) {

                mkdir(
                    $directory,
                    0755,
                    true
                );
            }


            $file->move(
                $directory,
                $fileName
            );


            $validated['pre_invoice_file'] =
                'uploads/projects/invoices/' .
                $fileName;
        }


        // ========================================================
        // CREATE
        // ========================================================

        $project =
            Project::create(
                $validated
            );


        return response()->json([

            'success' => true,

            'message' =>
                'Project created successfully',

            'project' =>
                $project

        ], 201);
    }


    // ============================================================
    // INDEX
    // ============================================================

    public function projectIndex()
    {
        $projects =
            Project::latest()->get();


        return response()->json([

            'success' => true,

            'projects' =>
                $projects

        ], 200);
    }


    // ============================================================
    // SHOW
    // ============================================================

    public function projectShow($id)
    {
        $project =
            Project::find($id);


        if (!$project) {

            return response()->json([

                'success' => false,

                'message' =>
                    'Project not found'

            ], 404);
        }


        return response()->json([

            'success' => true,

            'project' =>
                $project

        ], 200);
    }


    // ============================================================
    // UPDATE
    // ============================================================

    public function projectUpdate(
        Request $request,
        $id
    ) {

        $project =
            Project::find($id);


        if (!$project) {

            return response()->json([

                'success' => false,

                'message' =>
                    'Project not found'

            ], 404);
        }


        $validated = $request->validate([

            'project_code' =>
                'nullable|string|max:255',

            'project_name' =>
                'required|string|max:255',

            'project_profile' =>
                'nullable|string|max:255',

            'description' =>
                'nullable|string',

            'client_name' =>
                'nullable|string|max:255',

            'department' =>
                'nullable|string|max:255',

            'location' =>
                'nullable|string|max:255',

            'total_amount' =>
                'nullable|numeric',

            'total_income' =>
                'nullable|numeric',

            'total_expense' =>
                'nullable|numeric',

            'balance_amount' =>
                'nullable|numeric',

            'work_order_no' =>
                'nullable|string|max:255',

            'work_order_date' =>
                'nullable|date',

            'work_order_amount' =>
                'nullable|numeric',

            'work_order_file' =>
                'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'pre_invoice_no' =>
                'nullable|string|max:255',

            'pre_invoice_date' =>
                'nullable|date',

            'pre_invoice_amount' =>
                'nullable|numeric',

            'pre_invoice_file' =>
                'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',

            'start_date' =>
                'nullable|date',

            'expected_end_date' =>
                'nullable|date',

            'actual_end_date' =>
                'nullable|date',

            'work_completed_percentage' =>
                'nullable|numeric|min:0|max:100',

            'work_completed_details' =>
                'nullable|string',

            'status' =>
                'nullable|string|max:100',

            'remarks' =>
                'nullable|string',

        ]);


        // ========================================================
        // WORK ORDER FILE REPLACEMENT
        // ========================================================

        if (
            $request->hasFile(
                'work_order_file'
            )
        ) {

            if (
                $project->work_order_file &&
                file_exists(
                    public_path(
                        $project->work_order_file
                    )
                )
            ) {

                unlink(
                    public_path(
                        $project->work_order_file
                    )
                );
            }


            $file =
                $request->file(
                    'work_order_file'
                );


            $fileName =
                time() .
                '_work_order_' .
                preg_replace(
                    '/[^A-Za-z0-9\.\-_]/',
                    '_',
                    $file->getClientOriginalName()
                );


            $directory =
                public_path(
                    'uploads/projects/work-orders'
                );


            if (!is_dir($directory)) {

                mkdir(
                    $directory,
                    0755,
                    true
                );
            }


            $file->move(
                $directory,
                $fileName
            );


            $validated['work_order_file'] =
                'uploads/projects/work-orders/' .
                $fileName;
        }


        // ========================================================
        // PRE INVOICE FILE REPLACEMENT
        // ========================================================

        if (
            $request->hasFile(
                'pre_invoice_file'
            )
        ) {

            if (
                $project->pre_invoice_file &&
                file_exists(
                    public_path(
                        $project->pre_invoice_file
                    )
                )
            ) {

                unlink(
                    public_path(
                        $project->pre_invoice_file
                    )
                );
            }


            $file =
                $request->file(
                    'pre_invoice_file'
                );


            $fileName =
                time() .
                '_pre_invoice_' .
                preg_replace(
                    '/[^A-Za-z0-9\.\-_]/',
                    '_',
                    $file->getClientOriginalName()
                );


            $directory =
                public_path(
                    'uploads/projects/invoices'
                );


            if (!is_dir($directory)) {

                mkdir(
                    $directory,
                    0755,
                    true
                );
            }


            $file->move(
                $directory,
                $fileName
            );


            $validated['pre_invoice_file'] =
                'uploads/projects/invoices/' .
                $fileName;
        }


        // ========================================================
        // UPDATE
        // ========================================================

        $project->update(
            $validated
        );


        $project->refresh();


        return response()->json([

            'success' => true,

            'message' =>
                'Project updated successfully',

            'project' =>
                $project

        ], 200);
    }


    // ============================================================
    // DELETE
    // ============================================================

    public function projectDestroy($id)
    {
        $project =
            Project::find($id);


        if (!$project) {

            return response()->json([

                'success' => false,

                'message' =>
                    'Project not found'

            ], 404);
        }


        // Delete work order file

        if (
            $project->work_order_file &&
            file_exists(
                public_path(
                    $project->work_order_file
                )
            )
        ) {

            unlink(
                public_path(
                    $project->work_order_file
                )
            );
        }


        // Delete invoice file

        if (
            $project->pre_invoice_file &&
            file_exists(
                public_path(
                    $project->pre_invoice_file
                )
            )
        ) {

            unlink(
                public_path(
                    $project->pre_invoice_file
                )
            );
        }


        // Delete database record

        $project->delete();


        return response()->json([

            'success' => true,

            'message' =>
                'Project deleted successfully'

        ], 200);
    }
}

