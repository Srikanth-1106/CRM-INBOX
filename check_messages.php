<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Message;
use App\Models\Conversation;

$senderId = 'ig_ca5546b379';
echo "Checking sender: $senderId\n";

$conv = Conversation::where('sender_id', $senderId)->first();
if (!$conv) {
    die("No conversation found for $senderId\n");
}

echo "Conversation ID: " . (string)$conv->_id . "\n";
echo "Last Message: " . $conv->last_message . " at " . $conv->last_message_at . "\n";

$messages = Message::where('conversation_id', (string)$conv->_id)->orderBy('timestamp', 'asc')->get();
echo "Total Messages: " . $messages->count() . "\n";

foreach ($messages as $m) {
    echo sprintf("[%s] %s | %s | %s\n", 
        $m->direction, 
        $m->timestamp->format('Y-m-d H:i:s'),
        $m->text,
        $m->created_at ? $m->created_at->format('H:i:s') : 'N/A'
    );
}
