<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use App\Services\DocumentPreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Throwable;

class DocumentController extends Controller
{
    private const MAX_UPLOAD_KB = 20480; // 20 MB
    private const MAX_PREVIEW_BYTES = 15 * 1024 * 1024; // 15 MB
    private const PREVIEW_CACHE_VERSION = 'v2';

    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->toString() ?: null;
        $category = $request->string('category')->trim()->toString() ?: null;

        $workspace = $request->user()->defaultWorkspace();

        $projects = $workspace->projects()
            ->with([
                'documents' => function ($query) use ($search, $category) {
                    if ($search !== null) {
                        $query->where('original_name', 'like', "%{$search}%");
                    }

                    if ($category !== null) {
                        $query->where('category', $category);
                    }

                    $query->with('task:id,title')->latest();
                },
            ])
            ->get(['id', 'name']);

        $documents = $projects
            ->flatMap(function (Project $project) {
                return $project->documents->map(fn (Document $doc) => [
                    'id' => $doc->id,
                    'original_name' => $doc->original_name,
                    'category' => $doc->category,
                    'size' => $doc->size,
                    'size_formatted' => $doc->size_formatted,
                    'mime_type' => $doc->mime_type,
                    'download_url' => $doc->download_url,
                    'project_name' => $project->name,
                    'project_id' => $doc->project_id,
                    'task_title' => $doc->task?->title,
                    'created_at' => $doc->created_at,
                ]);
            })
            ->values();

        return Inertia::render('documents/Index', [
            'documents' => $documents,
            'projects' => $projects->map(fn (Project $p) => ['id' => $p->id, 'name' => $p->name]),
            'search' => $search,
            'category' => $category,
            'stats' => [
                'total' => $documents->count(),
                'total_size' => $this->formatSize((int) $documents->sum('size')),
            ],
        ]);
    }

    public function store(Request $request)
    {
        if ($request->isMethod('post') && ! $request->hasFile('file')) {
            return back()->withErrors([
                'file' => 'File tidak terkirim atau melebihi batas maksimum 20 MB.',
            ]);
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:' . self::MAX_UPLOAD_KB],
            'project_id' => ['required', 'exists:projects,id'],
            'task_id' => ['nullable', 'exists:tasks,id'],
            'category' => ['required', 'in:report,presentation,image,spreadsheet,other'],
        ]);

        $project = Project::with('workspace.user')->findOrFail($validated['project_id']);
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
            'category' => $validated['category'],
            'task_id' => $validated['task_id'] ?? null,
        ]);

        $project->workspace?->user?->activityLogs()->create([
            'action' => 'uploaded',
            'subject_type' => Document::class,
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
            $document->original_name,
        );
    }

    public function destroy(Document $document)
    {
        Gate::authorize('delete', $document);

        try {
            Storage::disk('local')->delete($document->path);
        } catch (Throwable $e) {
            Log::error('Document delete failed', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);
        }

        $document->delete();

        return back();
    }

    public function preview(Document $document)
    {
        Gate::authorize('view', $document);

        $document->load('project:id,name', 'task:id,title');
        $previewType = $this->previewKind($document);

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
                'previewable' => $previewType !== 'unsupported',
                'preview_type' => $previewType,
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
        } catch (Throwable) {
            abort(404, 'File tidak ditemukan.');
        }
    }

    public function previewData(Document $document, DocumentPreviewer $previewer)
    {
        Gate::authorize('view', $document);

        $kind = $this->previewKind($document);

        if (! in_array($kind, ['spreadsheet', 'presentation'], true)) {
            abort(404);
        }

        if ($document->size > self::MAX_PREVIEW_BYTES) {
            return response()->json([
                'error' => 'File terlalu besar untuk pratinjau (maksimal 15 MB).',
            ], 422);
        }

        $ext = strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION));
        $timestamp = $document->updated_at?->timestamp ?? 0;
        $key = 'doc-preview:' . self::PREVIEW_CACHE_VERSION . ":{$document->id}:{$timestamp}";

        try {
            $data = Cache::remember($key, 3600, function () use ($previewer, $document, $kind, $ext) {
                $path = Storage::disk('local')->path($document->path);

                return $kind === 'spreadsheet'
                    ? $previewer->spreadsheet($path, $ext)
                    : $previewer->presentation($path);
            });
        } catch (Throwable $e) {
            Log::warning('Document preview failed', [
                'document_id' => $document->id,
                'kind' => $kind,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'File ini tidak dapat dibaca untuk pratinjau.',
            ], 422);
        }

        return response()->json($data);
    }

    private function previewKind(Document $document): string
    {
        $ext = strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION));

        return match (true) {
            in_array($ext, ['xlsx', 'xls', 'csv'], true) => 'spreadsheet',
            $ext === 'pptx' => 'presentation',
            default => $this->previewType($document->mime_type),
        };
    }

    private function previewType(string $mimeType): string
    {
        return match (true) {
            $mimeType === 'application/pdf' => 'pdf',
            str_starts_with($mimeType, 'image/') => 'image',
            in_array($mimeType, ['text/plain', 'text/markdown'], true) => 'text',
            default => 'unsupported',
        };
    }

    private function formatSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 1) . ' MB';
    }
}