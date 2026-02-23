<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Message;
use App\Models\Conversation;

$senderId = 'ig_c1152b3789';
echo "CHECKING MESSAGES FOR: $senderId\n";

$conv = Conversation::where('sender_id', $senderId)->first();
if (!$conv) {
    die("No conversation found for $senderId\n");
}

$convId = (string)$conv->_id;
echo "CONV ID: $convId\n";

$messages = Message::where('conversation_id', $convId)->orderBy('created_at', 'asc')->get();
echo "TOTAL MESSAGES: " . $messages->count() . "\n";

foreach ($messages as $m) {
    echo sprintf("[%s] [%s] %s\n", 
        $m->created_at->format('H:i:s'),
        $m->direction,
        $m->text
    );
}
