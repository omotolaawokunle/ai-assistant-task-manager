<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['conversation_id', 'role', 'content'];

    const UPDATED_AT = null;

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function task()
    {
        return $this->hasOne(Task::class, 'source_message_id');
    }
}
