<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateTaskDraft;
use App\Models\AiWorkProposal;
use App\Models\Task;
use App\Models\TaskDraft;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AiWorkController extends Controller
{
    public function approve(Request $request, AiWorkProposal $proposal)
    {
        abort_unless($proposal->user_id === $request->user()->id, 403);

        $project = $proposal->project;
        Gate::authorize('update', $project);

        if ($proposal->status !== 'pending') {
            throw ValidationException::withMessages([
                'proposal' => 'Usulan ini sudah diproses.',
            ]);
        }

        $ids = collect($proposal->tasks)->where('action', 'draft')->pluck('task_id');

        // Periksa ulang: task bisa saja sudah selesai atau dihapus sejak usulan dibuat
        $tasks = $project->tasks()
            ->whereIn('id', $ids)
            ->where('status', '!=', 'done')
            ->get()
            ->keyBy('id');

        $spacing = (int) config('services.ai.job_spacing', 12);
        $count = 0;

        foreach ($ids as $id) {
            $task = $tasks->get($id);

            if (!$task) {
                continue;
            }

            $draft = TaskDraft::create([
                'user_id' => $request->user()->id,
                'project_id' => $project->id,
                'task_id' => $task->id,
                'proposal_id' => $proposal->id,
                'status' => 'queued',
            ]);

            GenerateTaskDraft::dispatch($draft->id)->delay(now()->addSeconds($count * $spacing));

            $count++;
        }

        $proposal->update(['status' => $count > 0 ? 'approved' : 'dismissed']);

        if ($count > 0) {
            $request->user()->activityLogs()->create([
                'action' => 'ai_drafted',
                'subject_type' => $project::class,
                'subject_id' => $project->id,
                'description' => "Menyetujui pembuatan draf AI untuk {$count} task di proyek \"{$project->name}\"",
            ]);
        }

        return back();
    }

    public function dismiss(Request $request, AiWorkProposal $proposal)
    {
        abort_unless($proposal->user_id === $request->user()->id, 403);

        if ($proposal->status === 'pending') {
            $proposal->update(['status' => 'dismissed']);
        }

        return back();
    }

    public function retryDraft(TaskDraft $draft)
    {
        Gate::authorize('update', $draft->project);

        if ($draft->status !== 'failed') {
            throw ValidationException::withMessages(['draft' => 'Hanya draf yang gagal yang bisa diulang.']);
        }

        $draft->update(['status' => 'queued', 'error' => null]);

        GenerateTaskDraft::dispatch($draft->id);

        return back();
    }

    public function destroyDraft(TaskDraft $draft)
    {
        Gate::authorize('update', $draft->project);

        $draft->delete();

        return back();
    }

    public function draftToNote(Request $request, TaskDraft $draft)
    {
        Gate::authorize('update', $draft->project);

        if ($draft->status !== 'ready') {
            throw ValidationException::withMessages(['draft' => 'Draf belum siap.']);
        }

        $content = $request->string('content_override')->toString();

        $note = $draft->project->notes()->create([
            'title' => Str::limit('Draf AI: ' . $draft->task->title, 250, ''),
            'type' => 'task',
            'task_id' => $draft->task_id,
            'content' => $content !== '' ? $content : $draft->content,
        ]);

        $request->user()->activityLogs()->create([
            'action' => 'created',
            'subject_type' => $note::class,
            'subject_id' => $note->id,
            'description' => "Menyimpan draf AI \"{$draft->task->title}\" sebagai catatan",
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draft saved as a note.']);

        return back();
    }

    // Draf baru dari jawaban asisten ("Open in editor")
    public function storeDraft(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:200000'],
        ]);

        TaskDraft::create([
            'user_id' => $request->user()->id,
            'project_id' => $task->project_id,
            'task_id' => $task->id,
            'status' => 'ready',
            'content' => $data['content'],
            'format' => 'markdown', // jawaban asisten masih berupa teks markdown
        ]);

        return back();
    }

    public function updateDraft(Request $request, TaskDraft $draft)
    {
        Gate::authorize('update', $draft->project);

        if ($draft->status !== 'ready') {
            throw ValidationException::withMessages([
                'draft' => 'Draf belum siap untuk diedit.',
            ]);
        }

        $data = $request->validate([
            'content' => ['present', 'nullable', 'string', 'max:300000'],
        ]);

        // Begitu disimpan dari editor, draf permanen berformat HTML
        $draft->update(['content' => $data['content'] ?? '', 'format' => 'html']);

        return response()->json(['saved' => true, 'updated_at' => $draft->updated_at]);
    }
}