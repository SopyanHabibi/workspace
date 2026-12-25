<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskDraft extends Model
{
    protected $fillable = [
        'user_id', 'project_id', 'task_id', 'proposal_id',
        'status', 'content', 'error', 'tokens', 'format',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}