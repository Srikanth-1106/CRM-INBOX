<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function receive(Request $request)
    {
        // Absolute raw debug dump
        file_put_contents(storage_path('logs/webhook_debug.log'), "[" . date('Y-m-d H:i:s') . "] " . $request->getContent() . "\n", FILE_APPEND);

        // Validate webhook secret
        $secret = $request->header('X-Webhook-Token');
        if ($secret !== config('services.webhook_secret')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        // Log the full raw payload for debugging auto-replies
        Log::info('[WEBHOOK] RAW: ' . json_encode($payload));
        Log::info('[WEBHOOK] Received: ' . ($payload['object'] ?? '?') . ' entries=' . count($payload['entry'] ?? []));

        try {
            $object  = $payload['object'] ?? 'unknown';
            $channel = strtolower($object) === 'page' ? 'facebook' : strtolower($object);

            $entries = $payload['entry'] ?? [];
            foreach ($entries as $entry) {
                foreach ($entry['messaging'] ?? [] as $messaging) {
                    $senderId = $messaging['sender']['id'] ?? null;
                    $text     = $messaging['message']['text'] ?? '';
                    $mid      = $messaging['message']['mid'] ?? null;
                    
                    // The mock server provides 'time' at the entry level (13-digit ms)
                    $timestampMs = $entry['time'] ?? $messaging['timestamp'] ?? null;
                    $ts = $timestampMs 
                        ? \Carbon\Carbon::createFromTimestamp((float)$timestampMs / 1000)
                        : now();

                    Log::info('[WEBHOOK] Sender: ' . $senderId . ' | text: ' . substr($text, 0, 60));

                    if (!$senderId) continue;

                    // Upsert contact
                    $contact = Contact::firstOrNew(['sender_id' => $senderId]);
                    $needsProfile = !$contact->exists
                        || empty($contact->name)
                        || $contact->name === $senderId;

                    if ($needsProfile) {
                        $profile = $this->fetchProfile($senderId);
                        $contact->channel = $channel;
                        $contact->tags    = $contact->tags ?? [];
                        $contact->name    = $profile['name'] ?? $profile['username'] ?? $senderId;
                        $contact->avatar  = $profile['profile_pic'] ?? $profile['avatar'] ?? null;
                        $contact->save();
                    }

                    // Upsert conversation
                    $conversation = Conversation::firstOrNew(['sender_id' => $senderId]);
                    $conversation->channel         = $channel;
                    $conversation->last_message    = $text;
                    $conversation->last_message_at = $ts;
                    $conversation->unread_count    = ($conversation->unread_count ?? 0) + 1;
                    $conversation->save();

                    // Store message
                    $message = Message::create([
                        'conversation_id' => (string) $conversation->_id,
                        'sender_id'       => $senderId,
                        'text'            => $text,
                        'direction'       => 'inbound',
                        'channel'         => $channel,
                        'mid'             => $mid ?? 'auto_' . uniqid(),
                        'timestamp'       => $ts,
                    ]);
                    
                    Log::info('[WEBHOOK] Saved message ' . $message->_id . ' for ' . $senderId);
                }
            }

            return response()->json(['status' => 'ok']);
        } catch (\Throwable $e) {
            Log::error('Webhook error: ' . $e->getMessage());
            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    private function fetchProfile(string $senderId): array
    {
        try {
            $response = Http::withoutVerifying()->withHeaders([
                'X-Api-Key' => config('services.mock_api_token'),
            ])->timeout(5)->get(config('services.mock_server_url') . '/profile/' . $senderId);

            if ($response->ok()) {
                return $response->json() ?? [];
            }
        } catch (\Throwable $e) {
            Log::warning('Profile fetch failed for ' . $senderId . ': ' . $e->getMessage());
        }

        return [];
    }
}
