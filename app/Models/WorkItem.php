<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class WorkItem extends Model
{
    protected $fillable = ['user_id', 'title', 'brief', 'deadline', 'status', 'plan', 'project_id', 'intake'];

    protected $casts = [
        'deadline' => 'date',
        'plan' => 'array',
        'intake' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function attachments()
    {
        return $this->hasMany(WorkItemAttachment::class);
    }

    protected static function booted(): void
    {
        // Permintaan yang dibatalkan atau dihapus: file lampirannya ikut dibersihkan.
        // (Setelah jadi project, baris lampiran sudah dihapus lebih dulu, jadi file aman.)
        static::deleting(function (WorkItem $item) {
            $paths = $item->attachments()->pluck('path')->all();

            if ($paths) {
                Storage::disk('local')->delete($paths);
            }
        });
    }
}