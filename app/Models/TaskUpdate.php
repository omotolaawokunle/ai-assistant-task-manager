<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskUpdate extends Model
{
    protected $fillable = [
        'task_id',
        'message_id',
        'previous_status',
        'new_status',
        'note',
        'root_cause',
        'resolution_summary',
    ];

    const UPDATED_AT = null;

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function message()
    {
        return $this->belongsTo(Message::class);
    }
}
