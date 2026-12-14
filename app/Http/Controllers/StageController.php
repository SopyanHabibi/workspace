<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\WorkflowStage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StageController extends Controller
{
    public function store(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $last = WorkflowStage::where('project_id', $project->id)->max('position');

        $project->stages()->create($data + ['position' => ($last ?? -1) + 1]);

        return back();
    }

    public function update(Request $request, WorkflowStage $stage)
    {
        Gate::authorize('update', $stage->project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $stage->update($data);

        return back();
    }

    public function destroy(WorkflowStage $stage)
    {
        Gate::authorize('update', $stage->project);

        // Task di tahapan ini tidak ikut terhapus, hanya dilepas dari tahapan
        Task::where('stage_id', $stage->id)->update(['stage_id' => null]);

        $stage->delete();

        return back();
    }
}