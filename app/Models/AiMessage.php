<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    protected $fillable = ['user_id', 'project_id', 'task_id', 'proposal_id', 'role', 'content'];

    public function proposal()
    {
        return $this->belongsTo(AiWorkProposal::class, 'proposal_id');
    }
}