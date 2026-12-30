<?php

namespace App\Http\Controllers;

use App\Support\TaskPriority;
use App\Models\WorkItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    private function activeIntake($user): ?array
    {
        $item = WorkItem::with('attachments')
            ->where('user_id', $user->id)
            ->whereNotNull('intake')
            ->whereIn('status', ['draft', 'planned'])
            ->latest('updated_at')
            ->first();

        if (!$item) {
            return null;
        }

        return [
            'id' => $item->id,
            'status' => $item->status,
            'title' => $item->title,
            'deadline' => $item->deadline?->toDateString(),
            'messages' => $item->intake,
            'attachments' => $item->attachments->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->original_name,
                'size' => $a->size,
            ]),
            'plan' => $item->status === 'planned' ? $item->plan : null,
        ];
    }
    public function index(Request $request)
    {
        $workspace = $request->user()->defaultWorkspace();

        $projects = $workspace->projects()
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn($q) => $q->where('status', 'done'),
            ])
            ->get();

        $upcomingTasks = $workspace->projects()
            ->with('tasks.dependencies')
            ->get()
            ->pluck('tasks')
            ->flatten()
            ->where('status', '!=', 'done')
            ->reject(fn($task) => $task->isBlocked())
            ->sortByDesc(fn($task) => TaskPriority::score($task))
            ->take(5)
            ->values()
            ->map(fn($task) => [
                'id' => $task->id,
                'title' => $task->title,
                'project_id' => $task->project_id,
                'project_name' => $task->project->name,
                'importance' => $task->importance,
                'due_at' => $task->due_at,
                'priority_level' => TaskPriority::level($task),
            ]);

        $recentActivity = $workspace->user->activityLogs()
            ->latest()
            ->take(8)
            ->get(['action', 'description', 'created_at']);

        return Inertia::render('Dashboard', [
            'stats' => [
                'total_projects' => $projects->count(),
                'total_tasks' => $projects->sum('tasks_count'),
                'done_tasks' => $projects->sum('done_tasks_count'),
                'focus_minutes' => (int) \App\Models\FocusSession::where('user_id', $request->user()->id)->sum('minutes'),
            ],
            'projects' => $projects->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'status' => $p->status,
                'tasks_count' => $p->tasks_count,
                'done_tasks_count' => $p->done_tasks_count,
            ]),
            'upcomingTasks' => $upcomingTasks,
            'recentActivity' => $recentActivity,
            'intake' => $this->activeIntake($request->user())
        ]);
    }
}