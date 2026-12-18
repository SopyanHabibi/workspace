<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiWorkProposal extends Model
{
    protected $fillable = ['user_id', 'project_id', 'summary', 'tasks', 'status'];

    protected $casts = ['tasks' => 'array'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}