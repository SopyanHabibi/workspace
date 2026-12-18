<?php

namespace App\Jobs;

use App\Models\TaskDraft;
use App\Services\Ai\AiException;
use App\Services\Ai\DraftWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateTaskDraft implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 120;

    public function __construct(public int $draftId) {}

    public function handle(DraftWriter $writer): void
    {
        $draft = TaskDraft::find($this->draftId);

        // Draf sudah dibuang pengguna, atau sudah selesai
        if (! $draft || $draft->status === 'ready') {
            return;
        }

        $draft->update(['status' => 'generating', 'error' => null]);

        try {
            $result = $writer->write($draft);
        } catch (AiException $e) {
            // Kuota habis atau server sibuk: coba lagi nanti, jangan langsung gagal
            if ($e->retryable && $this->attempts() < $this->tries) {
                $draft->update(['status' => 'queued']);
                $this->release(60 * $this->attempts());

                return;
            }

            $draft->update(['status' => 'failed', 'error' => $e->getMessage()]);

            return;
        }

        $draft->update([
            'status' => 'ready',
            'content' => $result['text'],
            'tokens' => ($result['usage']['input_tokens'] ?? 0) + ($result['usage']['output_tokens'] ?? 0),
        ]);
    }

    public function failed(\Throwable $e): void
    {
        TaskDraft::whereKey($this->draftId)->update([
            'status' => 'failed',
            'error' => 'Terjadi kesalahan tak terduga saat membuat draf.',
        ]);
    }
}