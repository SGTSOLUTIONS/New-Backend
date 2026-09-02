<?php
// app/Services/DocumentUploadService.php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentUploadService
{
    protected string $disk;
    protected string $basePath;

    public function __construct()
    {
        $this->disk = config('projectdocuments.disk', 'public');
        $this->basePath = config('projectdocuments.base_path', 'project-documents');
    }

    /**
     * Store a single uploaded file against a documentable model and
     * create the corresponding ProjectDocument row.
     */
    public function attach(
        Model $documentable,
        Project $project,
        UploadedFile $file,
        string $documentType = 'Other',
        ?string $description = null,
        ?int $uploadedBy = null
    ): ProjectDocument {
        $extension = strtolower($file->getClientOriginalExtension());

        // Generate a safe, unique filename — never trust the original name.
        $folder = $this->folderFor($documentable, $project);
        $safeName = Str::uuid()->toString() . '.' . $extension;

        $storedPath = $file->storeAs($folder, $safeName, $this->disk);

        return ProjectDocument::create([
            'project_id' => $project->id,
            'documentable_id' => $documentable->id,
            'documentable_type' => get_class($documentable),
            'document_type' => $documentType,
            'original_name' => $file->getClientOriginalName(),
            'file_name' => $safeName,
            'file_path' => $storedPath,
            'file_extension' => $extension,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'description' => $description,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * Store multiple uploaded files against a documentable model.
     *
     * @param  UploadedFile[]  $files
     * @return \Illuminate\Support\Collection<int, ProjectDocument>
     */
    public function attachMany(
        Model $documentable,
        Project $project,
        array $files,
        string $documentType = 'Other',
        ?string $description = null,
        ?int $uploadedBy = null
    ) {
        return collect($files)->map(
            fn (UploadedFile $file) => $this->attach(
                $documentable,
                $project,
                $file,
                $documentType,
                $description,
                $uploadedBy
            )
        );
    }

    /**
     * Replace an existing document's file in place (keeps the same row,
     * swaps out the stored file and metadata).
     */
    public function replace(ProjectDocument $document, UploadedFile $file): ProjectDocument
    {
        $oldPath = $document->file_path;

        $extension = strtolower($file->getClientOriginalExtension());
        $folder = dirname($oldPath) ?: $this->basePath;
        $safeName = Str::uuid()->toString() . '.' . $extension;

        $storedPath = $file->storeAs($folder, $safeName, $this->disk);

        // Delete old file before updating
        if ($oldPath && Storage::disk($this->disk)->exists($oldPath)) {
            Storage::disk($this->disk)->delete($oldPath);
        }

        $document->update([
            'original_name' => $file->getClientOriginalName(),
            'file_name' => $safeName,
            'file_path' => $storedPath,
            'file_extension' => $extension,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        return $document->fresh();
    }

    /**
     * Delete a document and its physical file
     */
    public function delete(ProjectDocument $document): bool
    {
        $disk = $this->disk;
        $path = $document->file_path;

        // Delete physical file
        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }

        // Delete database record
        return $document->delete();
    }

    protected function folderFor(Model $documentable, Project $project): string
    {
        $type = Str::snake(class_basename($documentable));
        return "{$this->basePath}/project-{$project->id}/{$type}-{$documentable->id}";
    }
}
