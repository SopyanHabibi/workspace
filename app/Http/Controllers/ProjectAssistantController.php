<?php

namespace App\Http\Controllers;

use App\Models\AiMessage;
use App\Models\Project;
use App\Services\Ai\AiException;
use App\Services\Ai\ProjectAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectAssistantController extends Controller
{
    public function store(Request $request, Project $project, ProjectAssistant $assistant)
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'task_id' => ['nullable', 'integer'],
        ]);

        // Task fokus hanya dipakai kalau memang milik project ini
        $task = !empty($data['task_id']) ? $project->tasks()->find($data['task_id']) : null;

        $history = AiMessage::where('user_id', $request->user()->id)
            ->where('project_id', $project->id)
            ->latest('id')
            ->take(20)
            ->get()
            ->reverse()
            ->values();

        try {
            $result = $assistant->reply($project, $task, $history, $data['message']);
        } catch (AiException $e) {
            throw ValidationException::withMessages(['message' => $e->getMessage()]);
        }

        // Disimpan berpasangan setelah AI berhasil menjawab
        $proposal = $result['proposal']
            ? $assistant->createProposal($project, $request->user()->id, $result['proposal'])
            : null;

        $reply = $result['text'];

        // Model mengusulkan sesuatu, tapi semuanya dilewati: jangan biarkan teksnya menjanjikan tombol
        if (!$proposal && !empty($result['proposal']['tasks'])) {
            $reply .= "\n\n(Tidak ada task yang bisa dikerjakan otomatis saat ini, jadi belum ada usulan yang perlu disetujui.)";
        }

        AiMessage::create([
            'user_id' => $request->user()->id,
            'project_id' => $project->id,
            'task_id' => $task?->id,
            'role' => 'user',
            'content' => $data['message'],
        ]);

        AiMessage::create([
            'user_id' => $request->user()->id,
            'project_id' => $project->id,
            'task_id' => $task?->id,
            'role' => 'assistant',
            'content' => $result['text'],
            'proposal_id' => $proposal?->id,
        ]);

        return back();
    }

    public function stream(Request $request, Project $project, ProjectAssistant $assistant)
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'task_id' => ['nullable', 'integer'],
        ]);

        $task = !empty($data['task_id']) ? $project->tasks()->find($data['task_id']) : null;
        $userId = $request->user()->id;

        $history = AiMessage::where('user_id', $userId)
            ->where('project_id', $project->id)
            ->latest('id')
            ->take(20)
            ->get()
            ->reverse()
            ->values();

        return response()->stream(function () use ($assistant, $project, $task, $history, $data, $userId) {
            set_time_limit(120);

            $send = function (string $event, array $payload): void {
                echo "event: {$event}\n";
                echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            };

            try {
                $result = $assistant->replyStream(
                    $project,
                    $task,
                    $history,
                    $data['message'],
                    fn(string $text) => $send('delta', ['text' => $text]),
                );

                $reply = $result['text'];

                $proposal = $result['proposal']
                    ? $assistant->createProposal($project, $userId, $result['proposal'])
                    : null;

                // Model mengusulkan sesuatu, tapi semuanya dilewati: jangan menjanjikan tombol
                if (!$proposal && !empty($result['proposal']['tasks'])) {
                    $reply .= "\n\n(Tidak ada task yang bisa dikerjakan otomatis saat ini, jadi belum ada usulan yang perlu disetujui.)";
                }

                // Disimpan berpasangan setelah AI berhasil menjawab
                AiMessage::create([
                    'user_id' => $userId,
                    'project_id' => $project->id,
                    'task_id' => $task?->id,
                    'role' => 'user',
                    'content' => $data['message'],
                ]);

                AiMessage::create([
                    'user_id' => $userId,
                    'project_id' => $project->id,
                    'task_id' => $task?->id,
                    'role' => 'assistant',
                    'content' => $reply,
                    'proposal_id' => $proposal?->id,
                ]);

                $send('done', ['reply' => $reply]);
            } catch (AiException $e) {
                $send('error', ['message' => $e->getMessage()]);
            } catch (\Throwable $e) {
                report($e);
                $send('error', ['message' => 'Terjadi kesalahan tak terduga. Coba lagi.']);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function destroy(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        AiMessage::where('user_id', $request->user()->id)
            ->where('project_id', $project->id)
            ->delete();

        return back();
    }
}