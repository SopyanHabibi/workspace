<?php

namespace App\Services\Planning;

use App\Models\Project;
use App\Models\Task;
use App\Models\WorkItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProjectGenerator
{
    public function generate(WorkItem $item): Project
    {
        $plan = $item->plan;
        $user = $item->user;

        return DB::transaction(function () use ($item, $plan, $user) {
            $project = $user->defaultWorkspace()->projects()->create([
                'name'        => $plan['project']['name'],
                'description' => $plan['project']['description'] ?? null,
                'status'      => 'active',
                'due_date'    => $item->deadline,
            ]);

            // Pass 1: stages dan task
            $taskIds = [];

            foreach (array_values($plan['stages']) as $position => $stageData) {
                $stage = $project->stages()->create([
                    'name'     => $stageData['name'],
                    'position' => $position,
                ]);

                foreach ($stageData['tasks'] as $t) {
                    $task = $project->tasks()->create([
                        'stage_id'   => $stage->id,
                        'title'      => $t['title'],
                        'status'     => 'todo',
                        'importance' => $t['importance'],
                        'due_at'     => ! empty($t['due_date'])
                            ? Carbon::parse($t['due_date'])->setTime(17, 0)
                            : null,
                    ]);

                    $taskIds[$t['key']] = $task->id;
                }
            }

            // Pass 2: dependency (setelah semua task punya ID)
            foreach ($plan['stages'] as $stageData) {
                foreach ($stageData['tasks'] as $t) {
                    foreach ($t['depends_on'] ?? [] as $depKey) {
                        Task::find($taskIds[$t['key']])
                            ->dependencies()
                            ->attach($taskIds[$depKey]);
                    }
                }
            }

            $item->update([
                'status'     => 'converted',
                'project_id' => $project->id,
            ]);

            $user->activityLogs()->create([
                'action'       => 'created',
                'subject_type' => Project::class,
                'subject_id'   => $project->id,
                'description'  => "Membuat proyek \"{$project->name}\" dari Inbox",
            ]);

            return $project;
        });
    }
}