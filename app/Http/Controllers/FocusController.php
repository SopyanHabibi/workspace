<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AiMessage;
use App\Models\FocusSession;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use App\Models\TaskDraft;
use App\Services\Ai\ProjectAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class FocusController extends Controller
{
    public function show(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        if ($task->isBlocked()) {
            return to_route('projects.show', $task->project_id);
        }

        $task->load('project:id,name', 'stage:id,name');
        $project = $task->project;

        $taskRow = fn($t) => [
            'id' => $t->id,
            'title' => $t->title,
            'status' => $t->status,
            'blocked' => $t->isBlocked(),
        ];

        $allTasks = $project->tasks()
            ->with(['dependencies' => fn($q) => $q->select('tasks.id', 'tasks.status')])
            ->orderBy('id')
            ->get(['id', 'stage_id', 'title', 'status']);

        return Inertia::render('focus/Show', [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status,
                'importance' => $task->importance,
                'due_at' => $task->due_at,
                'project_id' => $task->project_id,
                'project' => $project->name,
                'stage' => $task->stage?->name,
            ],
            'explorer' => [
                'project' => $project->name,
                'stages' => $project->stages()->get(['id', 'name'])->map(fn($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'tasks' => $allTasks->where('stage_id', $s->id)->values()->map($taskRow),
                ]),
                'unstaged' => $allTasks->filter(fn($t) => !$t->stage_id)->values()->map($taskRow),
            ],
            'notes' => $task->notes()->latest()->get()->map(fn($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'content' => $n->content,
            ]),
            'documents' => $task->documents()->latest()->get()->map(fn($d) => [
                'id' => $d->id,
                'original_name' => $d->original_name,
                'size_formatted' => $d->size_formatted,
            ]),
            'checklist' => $task->checklistItems()->orderBy('id')->get(['id', 'title', 'is_done']),
            'focusMinutes' => (int) FocusSession::where('task_id', $task->id)->sum('minutes'),
            'messages' => AiMessage::with('proposal')
                ->where('user_id', $request->user()->id)
                ->where('project_id', $task->project_id)
                ->latest('id')
                ->take(40)
                ->get()
                ->reverse()
                ->values()
                ->map(fn($m) => [
                    'id' => $m->id,
                    'role' => $m->role,
                    'content' => $m->content,
                    'proposal' => $m->proposal ? [
                        'id' => $m->proposal->id,
                        'summary' => $m->proposal->summary,
                        'status' => $m->proposal->status,
                        'tasks' => $m->proposal->tasks,
                    ] : null,
                ]),
            'aiEnabled' => ProjectAssistant::enabled(),
            'drafts' => TaskDraft::with('task:id,title')
                ->where('project_id', $task->project_id)
                ->select(['id', 'project_id', 'task_id', 'status', 'format', 'content', 'error'])
                ->latest('id')
                ->take(30)
                ->get()
                ->map(fn($d) => [
                    'id' => $d->id,
                    'task_id' => $d->task_id,
                    'task_title' => $d->task?->title,
                    'status' => $d->status,
                    'format' => $d->format,
                    'content' => $d->content,
                    'error' => $d->error,
                ]),
            'activity' => $this->buildActivity($task),
        ]);
    }

    private function buildActivity(Task $task): \Illuminate\Support\Collection
    {
        $logs = ActivityLog::where('subject_type', Task::class)
            ->where('subject_id', $task->id)
            ->get()
            ->map(fn($l) => [
                'type' => match ($l->action) {
                    'completed' => 'completed',
                    'focused' => 'focus',
                    default => 'created',
                },
                'label' => $l->description,
                'at' => $l->created_at?->toIso8601String() ?? '',
                '_sort' => $l->created_at?->timestamp ?? 0,
            ]);

        $sessions = FocusSession::where('task_id', $task->id)
            ->get()
            ->map(fn($s) => [
                'type' => 'focus',
                'label' => "Fokus {$s->minutes} menit",
                'at' => $s->created_at?->toIso8601String() ?? '',
                '_sort' => $s->created_at?->timestamp ?? 0,
            ]);

        $drafts = TaskDraft::where('task_id', $task->id)
            ->where('status', 'ready')
            ->get()
            ->map(fn($d) => [
                'type' => 'draft',
                'label' => 'Draf AI siap ditinjau',
                'at' => $d->updated_at?->toIso8601String() ?? '',
                '_sort' => $d->updated_at?->timestamp ?? 0,
            ]);

        return $logs->concat($sessions)->concat($drafts)
            ->sortByDesc('_sort')
            ->take(15)
            ->map(fn($item) => [
                'type' => $item['type'],
                'label' => $item['label'],
                'at' => $item['at'],
            ])
            ->values();
    }

    public function logSession(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'minutes' => ['required', 'integer', 'between:1,180'],
        ]);

        FocusSession::create([
            'user_id' => $request->user()->id,
            'task_id' => $task->id,
            'minutes' => $data['minutes'],
        ]);

        $request->user()->activityLogs()->create([
            'action' => 'focused',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'description' => "Fokus {$data['minutes']} menit pada tugas \"{$task->title}\"",
        ]);

        return back();
    }

    public function addItem(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $task->checklistItems()->create($data);

        return back();
    }

    public function toggleItem(TaskChecklistItem $item)
    {
        Gate::authorize('update', $item->task);

        $item->update(['is_done' => !$item->is_done]);

        return back();
    }

    public function removeItem(TaskChecklistItem $item)
    {
        Gate::authorize('update', $item->task);

        $item->delete();

        return back();
    }
}