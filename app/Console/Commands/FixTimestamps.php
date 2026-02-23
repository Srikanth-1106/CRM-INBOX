<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Console\Command;
use Carbon\Carbon;

class FixTimestamps extends Command
{
    protected $signature = 'fix:timestamps';
    protected $description = 'Fix messages and conversations with 1970 timestamps';

    public function handle()
    {
        $cutoff = Carbon::create(2000, 1, 1);
        
        $this->info("Identifying messages with 1970 timestamps...");
        
        $messages = Message::where('timestamp', '<', $cutoff)->get();
        
        if ($messages->isEmpty()) {
            $this->info("No messages with 1970 timestamps found.");
        } else {
            $this->info("Found " . $messages->count() . " messages to fix.");
            $bar = $this->output->createProgressBar($messages->count());
            $bar->start();

            foreach ($messages as $message) {
                // Use current time as guaranteed fix if created_at is suspicious
                $newTime = $message->created_at && $message->created_at->year > 2000 
                    ? $message->created_at 
                    : now();
                
                $message->setRawAttributes(['timestamp' => $newTime], true);
                $message->save();
                $bar->advance();
            }
            $bar->finish();
            $this->newLine();
            $this->info("Messages fixed.");
        }

        $this->info("Identifying conversations with 1970 last_message_at dates...");
        
        $conversations = Conversation::where('last_message_at', '<', $cutoff)->get();
        
        if ($conversations->isEmpty()) {
            $this->info("No conversations with 1970 timestamps found.");
        } else {
            $this->info("Found " . $conversations->count() . " conversations to fix.");
            foreach ($conversations as $conversation) {
                // Get the latest message for this conversation
                $latestMessage = Message::where('conversation_id', (string)$conversation->_id)
                    ->orderBy('timestamp', 'desc')
                    ->first();
                
                if ($latestMessage) {
                    $conversation->last_message_at = $latestMessage->timestamp;
                    $conversation->save();
                } else {
                    $conversation->last_message_at = $conversation->created_at ?: now();
                    $conversation->save();
                }
            }
            $this->info("Conversations fixed.");
        }

        return 0;
    }
}
