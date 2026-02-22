<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'user_id',
        'project_id',
        'parent_task_id',
        'title',
        'description',
        'status',
        'starts_at',
        'source_message_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'completed_at' => 'datetime',
            'embedding' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function parentTask()
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    public function subtasks()
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    public function sourceMessage()
    {
        return $this->belongsTo(Message::class, 'source_message_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function updates()
    {
        return $this->hasMany(TaskUpdate::class);
    }
}
