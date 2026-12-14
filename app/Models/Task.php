<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory;
    protected $fillable = ['project_id', 'stage_id', 'title', 'description', 'status', 'importance', 'due_at', 'completed_at'];
    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
    public function notes()
    {
        return $this->hasMany(Note::class);
    }
    public function events()
    {
        return $this->hasMany(Event::class);
    }
    public function documents()
    {
        return $this->hasMany(Document::class);
    }
    public function checklistItems()
    {
        return $this->hasMany(TaskChecklistItem::class);
    }
    public function stage()
    {
        return $this->belongsTo(WorkflowStage::class, 'stage_id');
    }

    // Task yang harus selesai lebih dulu
    public function dependencies()
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'depends_on_task_id');
    }

    // Task yang menunggu task ini
    public function dependents()
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'depends_on_task_id', 'task_id');
    }

    public function isBlocked(): bool
    {
        if ($this->relationLoaded('dependencies')) {
            return $this->dependencies->contains(fn($d) => $d->status !== 'done');
        }

        return $this->dependencies()->where('status', '!=', 'done')->exists();
    }

    /**
     * True kalau menambahkan "$taskId bergantung pada $dependsOnId" akan membuat lingkaran,
     * yaitu $dependsOnId sudah (langsung atau tidak langsung) bergantung pada $taskId.
     */
    public static function wouldCreateCycle(int $taskId, int $dependsOnId): bool
    {
        if ($taskId === $dependsOnId) {
            return true;
        }

        $stack = [$dependsOnId];
        $seen = [];

        while ($stack) {
            $current = array_pop($stack);

            if ($current === $taskId) {
                return true;
            }

            if (isset($seen[$current])) {
                continue;
            }

            $seen[$current] = true;

            $next = DB::table('task_dependencies')
                ->where('task_id', $current)
                ->pluck('depends_on_task_id')
                ->all();

            array_push($stack, ...$next);
        }

        return false;
    }
}

