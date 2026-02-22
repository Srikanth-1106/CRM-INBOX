<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Message extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'messages';

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'text',
        'direction',   // 'inbound' | 'outbound'
        'channel',
        'mid',
        'timestamp',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
    ];
}
