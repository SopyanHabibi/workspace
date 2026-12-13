<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkItem extends Model
{
    protected $fillable = ['user_id', 'title', 'brief', 'deadline', 'status', 'plan', 'project_id'];

    protected $casts = [
        'deadline' => 'date',
        'plan' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}