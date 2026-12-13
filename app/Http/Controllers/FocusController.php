<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class FocusController extends Controller
{
    public function show(Task $task)
    {
        Gate::authorize('update', $task);

        $task->load('project:id,name');

        return Inertia::render('focus/Show', [
            'task' => [
                'id'          => $task->id,
                'title'       => $task->title,
                'description' => $task->description,
                'status'      => $task->status,
                'importance'  => $task->importance,
                'due_at'      => $task->due_at,
                'project_id'  => $task->project_id,
                'project'     => $task->project->name,
            ],
        ]);
    }
}