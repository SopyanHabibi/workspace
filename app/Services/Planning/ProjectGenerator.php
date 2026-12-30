<?php

namespace App\Services\Planning;

use App\Models\Project;
use App\Models\Task;
use App\Models\WorkItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjectGenerator
{
    public function generate(WorkItem $item): Project
    {
        $plan = $item->plan;
        $user = $item->user;

        return DB::transaction(function () use ($item, $plan, $user) {
            $project = $user->defaultWorkspace()->projects()->create([
                'name' => $plan['project']['name'],
                'description' => $plan['project']['description'] ?? null,
                'status' => 'active',
                'due_date' => $item->deadline,
            ]);

            // Pass 1: stage dan task (sambil mencatat tanggal terakhir tiap stage)
            $taskIds = [];
            $milestones = [];

            foreach (array_values($plan['stages']) as $position => $stageData) {
                $stage = $project->stages()->create([
                    'name' => $stageData['name'],
                    'position' => $position,
                ]);

                $lastDue = null;

                foreach ($stageData['tasks'] as $t) {
                    $due = ! empty($t['due_date']) ? Carbon::parse($t['due_date'])->setTime(17, 0) : null;

                    $task = $project->tasks()->create([
                        'stage_id' => $stage->id,
                        'title' => $t['title'],
                        'status' => 'todo',
                        'importance' => $t['importance'],
                        'due_at' => $due,
                    ]);

                    $taskIds[$t['key']] = $task->id;

                    if ($due && (! $lastDue || $due->greaterThan($lastDue))) {
                        $lastDue = $due;
                    }
                }

                if ($lastDue) {
                    $milestones[] = [$stageData['name'], $lastDue];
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

            // Kalender: deadline project dan milestone akhir tiap stage
            if ($item->deadline) {
                $project->events()->create([
                    'title' => "Deadline: {$project->name}",
                    'starts_at' => $item->deadline->copy()->setTime(17, 0),
                ]);
            }

            foreach ($milestones as [$name, $date]) {
                $project->events()->create([
                    'title' => "Milestone: {$name}",
                    'starts_at' => $date,
                ]);
            }

            // Lampiran dari dashboard jadi dokumen project (file tidak dipindah, hanya didaftarkan)
            foreach ($item->attachments as $attachment) {
                $project->documents()->create([
                    'name' => (string) Str::uuid(),
                    'original_name' => $attachment->original_name,
                    'path' => $attachment->path,
                    'mime_type' => $attachment->mime_type,
                    'size' => $attachment->size,
                    'category' => $this->categoryFor($attachment->original_name),
                ]);
            }

            // Hanya baris lampiran yang dihapus. Filenya kini dipakai oleh dokumen project.
            $item->attachments()->delete();

            $item->update([
                'status' => 'converted',
                'project_id' => $project->id,
            ]);

            $user->activityLogs()->create([
                'action' => 'created',
                'subject_type' => Project::class,
                'subject_id' => $project->id,
                'description' => "Membuat proyek \"{$project->name}\" dari permintaan AI",
            ]);

            return $project;
        });
    }

    private function categoryFor(string $name): string
    {
        return match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'pdf', 'doc', 'docx' => 'report',
            'ppt', 'pptx' => 'presentation',
            'png', 'jpg', 'jpeg', 'webp', 'gif' => 'image',
            'xls', 'xlsx', 'csv' => 'spreadsheet',
            default => 'other',
        };
    }
}