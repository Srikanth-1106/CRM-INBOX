<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Conversation extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'conversations';

    protected $fillable = [
        'sender_id',
        'channel',
        'last_message',
        'last_message_at',
        'unread_count',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'unread_count' => 'integer',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'sender_id', 'sender_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'conversation_id', '_id');
    }
}
