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
        // Validate webhook secret
        $secret = $request->header('X-Webhook-Token');
        if ($secret !== env('WEBHOOK_SECRET', 'secret123')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $incoming = $request->all();
        
        // Handle both bulk (array of payloads) and single payload structure
        $payloads = isset($incoming[0]) ? $incoming : [$incoming];

        foreach ($payloads as $payload) {
            Log::info('[WEBHOOK] Processing payload: ' . ($payload['object'] ?? '?'));
            
            try {
                foreach ($payload['entry'] ?? [] as $entry) {
                    foreach ($entry['messaging'] ?? [] as $messaging) {
                        $senderId = $messaging['sender']['id'] ?? null;
                        $text     = $messaging['message']['text'] ?? '';
                        $mid      = $messaging['message']['mid'] ?? null;
                        
                        Log::info("[WEBHOOK] Entry - Sender: $senderId | Mid: $mid | Text: " . substr($text, 0, 50));

                        // The mock server provides 'time' at the entry level (13-digit ms)
                        $timestampMs = $entry['time'] ?? $messaging['timestamp'] ?? null;
                        $ts = $timestampMs 
                            ? \Carbon\Carbon::createFromTimestamp((float)$timestampMs / 1000)
                            : now();

                        if (!$senderId) {
                            Log::warning('[WEBHOOK] Skipping entry: No sender ID');
                            continue;
                        }

                        // Check if message already exists
                        if ($mid && Message::where('mid', $mid)->exists()) {
                            continue;
                        }

                        // Upsert contact to ensure name matches mock server
                        $contact = $this->upsertContact($senderId, $payload['object'] ?? 'instagram');

                        $conversation = Conversation::where('sender_id', $senderId)->first();
                        if (!$conversation) {
                            // Create new if missing
                            $conversation = Conversation::create([
                                'contact_id' => (string) $contact->_id,
                                'sender_id'  => $senderId,
                                'channel'    => $payload['object'] ?? 'instagram',
                                'last_message' => $text,
                                'last_message_at' => $ts,
                                'unread_count' => 1,
                            ]);
                        } else {
                            $conversation->last_message = $text;
                            $conversation->last_message_at = $ts;
                            $conversation->unread_count++;
                            $conversation->save();
                        }

                        // Store message
                        $message = Message::create([
                            'conversation_id' => (string) $conversation->_id,
                            'sender_id'       => $senderId,
                            'text'            => $text,
                            'direction'       => 'inbound',
                            'channel'         => $payload['object'] ?? 'instagram',
                            'mid'             => $mid ?? 'auto_' . uniqid(),
                            'timestamp'       => $ts,
                        ]);

                        Log::info('[WEBHOOK] Saved message ' . $message->_id . ' for ' . $senderId);
                    }
                }
            } catch (\Exception $e) {
                Log::error('[WEBHOOK] Error: ' . $e->getMessage());
            }
        }

        return response()->json(['success' => true]);
    }

    private function upsertContact(string $senderId, string $object): Contact
    {
        $channel = strtolower($object) === 'page' ? 'facebook' : strtolower($object);
        
        $contact = Contact::firstOrNew(['sender_id' => $senderId]);
        
        // Always try to fetch name if it's just the ID or missing
        if (!$contact->exists || empty($contact->name) || $contact->name === $senderId) {
            $profile = $this->fetchProfile($senderId);
            $contact->channel = $channel;
            $contact->name    = $profile['name'] ?? $profile['username'] ?? $senderId;
            $contact->avatar  = $profile['profile_pic'] ?? $profile['avatar'] ?? null;
            $contact->save();
        }

        return $contact;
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
