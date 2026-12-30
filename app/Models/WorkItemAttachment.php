<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkItemAttachment extends Model
{
    protected $fillable = ['work_item_id', 'original_name', 'path', 'mime_type', 'size'];
}