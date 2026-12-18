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

    public function destroy(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        AiMessage::where('user_id', $request->user()->id)
            ->where('project_id', $project->id)
            ->delete();

        return back();
    }
}