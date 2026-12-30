<?php

namespace App\Http\Controllers;

use App\Models\WorkItem;
use App\Services\Ai\AiException;
use App\Services\Ai\IntakeAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IntakeController extends Controller
{
    private const MAX_FILES = 5;

    private const MAX_TOTAL_BYTES = 15 * 1024 * 1024;

    public function store(Request $request, IntakeAssistant $assistant)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
            'files' => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'files.*' => $this->fileRules(),
        ]);

        $files = $request->file('files', []);
        $this->guardFiles($files);

        $item = WorkItem::create([
            'user_id' => $request->user()->id,
            'title' => Str::limit($data['message'], 80, ''),
            'brief' => $data['message'],
            'status' => 'draft',
            'intake' => [['role' => 'user', 'content' => $data['message']]],
        ]);

        $this->attach($item, $files);

        return $this->runTurn($item, $assistant);
    }

    public function reply(Request $request, WorkItem $workItem, IntakeAssistant $assistant)
    {
        Gate::authorize('update', $workItem);
        abort_unless($workItem->intake !== null && $workItem->status === 'draft', 404);

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:3000'],
            'files' => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'files.*' => $this->fileRules(),
        ]);

        $last = collect($workItem->intake)->last();

        if (($last['role'] ?? null) !== 'assistant') {
            throw ValidationException::withMessages([
                'message' => 'Tunggu balasan asisten dulu, atau klik Try again.',
            ]);
        }

        $files = $request->file('files', []);
        $this->guardFiles($files, $workItem->attachments()->count());
        $this->attach($workItem, $files);

        $text = trim((string) ($data['message'] ?? ''))
            ?: (count($files) ? 'Aku melampirkan file tambahan.' : 'Tidak ada tambahan. Lanjutkan dengan asumsi yang wajar.');

        $messages = $workItem->intake;
        $messages[] = ['role' => 'user', 'content' => $text];
        $workItem->update(['intake' => $messages]);

        return $this->runTurn($workItem->fresh(), $assistant);
    }

    // Mengulang giliran yang gagal (pesan terakhir masih dari pengguna)
    public function retry(WorkItem $workItem, IntakeAssistant $assistant)
    {
        Gate::authorize('update', $workItem);
        abort_unless($workItem->intake !== null && $workItem->status === 'draft', 404);

        $last = collect($workItem->intake)->last();

        if (($last['role'] ?? null) !== 'user') {
            throw ValidationException::withMessages(['message' => 'Tidak ada yang perlu diulang.']);
        }

        return $this->runTurn($workItem, $assistant);
    }

    public function cancel(WorkItem $workItem)
    {
        Gate::authorize('delete', $workItem);

        $workItem->delete(); // file lampiran ikut dibersihkan lewat event model

        return back();
    }

    private function runTurn(WorkItem $item, IntakeAssistant $assistant)
    {
        try {
            $assistant->turn($item);
        } catch (AiException $e) {
            throw ValidationException::withMessages(['message' => $e->getMessage()]);
        }

        return back();
    }

    private function attach(WorkItem $item, array $files): void
    {
        foreach ($files as $file) {
            $item->attachments()->create([
                'original_name' => $file->getClientOriginalName(),
                'path' => $file->store('documents', 'local'),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }

    private function fileRules(): array
    {
        return [
            'file',
            'max:10240',
            'extensions:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,md,png,jpg,jpeg,webp',
        ];
    }

    private function guardFiles(array $files, int $existing = 0): void
    {
        if ($existing + count($files) > self::MAX_FILES) {
            throw ValidationException::withMessages(['files' => 'Maksimal ' . self::MAX_FILES . ' file per permintaan.']);
        }

        if (collect($files)->sum(fn ($f) => $f->getSize()) > self::MAX_TOTAL_BYTES) {
            throw ValidationException::withMessages(['files' => 'Total ukuran file maksimal 15 MB.']);
        }
    }
}