<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
        return $this->dependencies()->where('status', '!=', 'done')->exists();
    }
}

