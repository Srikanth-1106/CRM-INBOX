<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Contact extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'contacts';

    protected $fillable = [
        'sender_id',
        'name',
        'avatar',
        'channel',
        'tags',
    ];

    protected $casts = [
        'tags' => 'array',
    ];

    public function conversations()
    {
        return $this->hasMany(Conversation::class, 'sender_id', 'sender_id');
    }
}
