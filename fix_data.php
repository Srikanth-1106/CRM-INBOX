<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

use App\Models\Message;
use App\Models\Conversation;
use Carbon\Carbon;

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Fixing timestamps starting...\n";

$messages = Message::all();
foreach ($messages as $m) {
    if ($m->timestamp && $m->timestamp->year < 2000) {
        $old = $m->timestamp->toIso8601String();
        // Use created_at if it looks like 2026
        if ($m->created_at && $m->created_at->year > 2000) {
            $m->timestamp = $m->created_at;
        } else {
            $m->timestamp = Carbon::now();
        }
        $m->save();
        echo "Fixed message {$m->id}: {$old} -> {$m->timestamp->toIso8601String()}\n";
    }
}

$conversations = Conversation::all();
foreach ($conversations as $c) {
    if ($c->last_message_at && $c->last_message_at->year < 2000) {
        $old = $c->last_message_at->toIso8601String();
        // Get latest message
        $latest = Message::where('conversation_id', (string)$c->_id)->orderBy('timestamp', 'desc')->first();
        if ($latest) {
            $c->last_message_at = $latest->timestamp;
        } else {
            $c->last_message_at = Carbon::now();
        }
        $c->save();
        echo "Fixed conversation {$c->_id}: {$old} -> {$c->last_message_at->toIso8601String()}\n";
    }
}

echo "Done.\n";
