<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->toString() ?: null;
        $category = $request->string('category')->toString() ?: null;

        $workspace = $request->user()->defaultWorkspace();

        $documents = $workspace->projects()
            ->with([
                'documents' => function ($q) use ($search, $category) {
                    if ($search) {
                        $q->where('original_name', 'like', "%{$search}%");
                    }
                    if ($category) {
                        $q->where('category', $category);
                    }
                    $q->with('task:id,title')->latest();
                }
            ])
            ->get()
            ->pluck('documents', 'name')
            ->map(fn($docs, $projectName) => $docs->map(fn($d) => [
                'id' => $d->id,
                'original_name' => $d->original_name,
                'category' => $d->category,
                'size_formatted' => $d->size_formatted,
                'mime_type' => $d->mime_type,
                'download_url' => $d->download_url,
                'project_name' => $projectName,
                'project_id' => $d->project_id,
                'task_title' => $d->task?->title,
                'created_at' => $d->created_at,
            ]))
            ->flatten(1)
            ->values();

        $projects = $workspace->projects()->get(['id', 'name']);

        $stats = [
            'total' => $documents->count(),
            'total_size' => $this->formatSize($workspace->projects()
                ->with('documents:id,project_id,size')
                ->get()
                ->pluck('documents')
                ->flatten()
                ->sum('size')),
        ];

        return Inertia::render('documents/Index', [
            'documents' => $documents,
            'projects' => $projects,
            'search' => $search,
            'category' => $category,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request)
    {
        // Tangkap file yang terlalu besar sebelum validasi Laravel
        if ($request->hasFile('file') === false && $request->isMethod('post')) {
            return back()->withErrors(['file' => 'File terlalu besar. Maksimum 20MB.']);
        }

        $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'project_id' => ['required', 'exists:projects,id'],
            'task_id' => ['nullable', 'exists:tasks,id'],
            'category' => ['required', 'in:report,presentation,image,spreadsheet,other'],
        ]);


        $project = Project::findOrFail($request->project_id);
        Gate::authorize('update', $project);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $path = $file->store('documents', 'local');

        $document = $project->documents()->create([
            'name' => Str::uuid(),
            'original_name' => $originalName,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'category' => $request->category,
            'task_id' => $request->task_id,
        ]);
        $project->workspace->user->activityLogs()->create([
            'action' => 'uploaded',
            'subject_type' => \App\Models\Document::class,
            'subject_id' => $document->id,
            'description' => "Mengunggah dokumen \"{$originalName}\" ke proyek \"{$project->name}\"",
        ]);

        return back();
    }

    public function download(Document $document)
    {
        Gate::authorize('view', $document);

        return Storage::disk('local')->download(
            $document->path,
            $document->original_name
        );
    }

    public function destroy(Document $document)
{
    Gate::authorize('delete', $document);

    try {
        Storage::disk('local')->delete($document->path);
    } catch (\Exception $e) {
        \Log::error('Document delete failed', ['error' => $e->getMessage()]);
    }

    $document->delete();

    return back();
}

    private function formatSize(int $bytes): string
    {
        if ($bytes < 1024)
            return "{$bytes} B";
        if ($bytes < 1048576)
            return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 1) . ' MB';
    }

    public function preview(Document $document)
    {
        Gate::authorize('view', $document);

        $document->load('project:id,name', 'task:id,title');

        return Inertia::render('documents/Preview', [
            'document' => [
                'id' => $document->id,
                'original_name' => $document->original_name,
                'category' => $document->category,
                'size_formatted' => $document->size_formatted,
                'mime_type' => $document->mime_type,
                'download_url' => $document->download_url,
                'project_name' => $document->project->name,
                'task_title' => $document->task?->title,
                'created_at' => $document->created_at,
                'preview_url' => route('documents.preview-file', $document->id),
                'previewable' => $this->isPreviewable($document->mime_type),
                'preview_type' => $this->previewType($document->mime_type),
            ],
        ]);
    }

    public function previewFile(Document $document)
{
    Gate::authorize('view', $document);

    try {
        return Storage::disk('local')->response(
            $document->path,
            $document->original_name,
            ['Content-Disposition' => 'inline'],
        );
    } catch (\Exception $e) {
        abort(404, 'File tidak ditemukan.');
    }
}

    private function isPreviewable(string $mimeType): bool
    {
        return in_array($mimeType, [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml',
            'text/plain',
            'text/markdown',
        ]);
    }

    private function previewType(string $mimeType): string
    {
        if ($mimeType === 'application/pdf')
            return 'pdf';
        if (str_starts_with($mimeType, 'image/'))
            return 'image';
        if (in_array($mimeType, ['text/plain', 'text/markdown']))
            return 'text';
        return 'unsupported';
    }
}