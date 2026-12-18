<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateTaskDraft;
use App\Models\AiWorkProposal;
use App\Models\TaskDraft;
use Illuminate\Http\Request;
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

            if (! $task) {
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

        $note = $draft->project->notes()->create([
            'title' => Str::limit('Draf AI: ' . $draft->task->title, 250, ''),
            'type' => 'task',
            'task_id' => $draft->task_id,
            'content' => $draft->content,
        ]);

        $request->user()->activityLogs()->create([
            'action' => 'created',
            'subject_type' => $note::class,
            'subject_id' => $note->id,
            'description' => "Menyimpan draf AI \"{$draft->task->title}\" sebagai catatan",
        ]);

        return back();
    }
}