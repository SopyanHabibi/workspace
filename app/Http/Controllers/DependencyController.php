<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DependencyController extends Controller
{
    public function store(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'depends_on_task_id' => ['required', 'integer', 'exists:tasks,id'],
        ]);

        $other = Task::findOrFail($data['depends_on_task_id']);

        if ($other->project_id !== $task->project_id) {
            throw ValidationException::withMessages([
                'depends_on_task_id' => 'Task harus berada di project yang sama.',
            ]);
        }

        if (Task::wouldCreateCycle($task->id, $other->id)) {
            throw ValidationException::withMessages([
                'depends_on_task_id' => 'Dependency ini akan membuat lingkaran (circular) antar task.',
            ]);
        }

        $task->dependencies()->syncWithoutDetaching([$other->id]);

        return back();
    }

    public function destroy(Task $task, Task $dependency)
    {
        Gate::authorize('update', $task);

        $task->dependencies()->detach($dependency->id);

        return back();
    }
}