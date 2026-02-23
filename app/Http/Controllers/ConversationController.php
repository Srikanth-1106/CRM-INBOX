<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConversationController extends Controller
{
    /** GET /api/conversations */
    public function index(Request $request)
    {
        $query = $request->input('search', '');

        $conversations = Conversation::orderBy('last_message_at', 'desc')
            ->get()
            ->map(function ($conv) use ($query) {
                $contact = Contact::where('sender_id', $conv->sender_id)->first();

                if ($query) {
                    $nameMatch    = $contact && stripos($contact->name, $query) !== false;
                    $messageMatch = stripos($conv->last_message, $query) !== false;
                    if (!$nameMatch && !$messageMatch) return null;
                }

                return [
                    'id'              => (string) $conv->_id,
                    'sender_id'       => $conv->sender_id,
                    'channel'         => $conv->channel,
                    'last_message'    => $conv->last_message,
                    'last_message_at' => $conv->last_message_at?->toIso8601String(),
                    'unread_count'    => $conv->unread_count ?? 0,
                    'contact'         => $contact ? [
                        'name'   => $contact->name,
                        'avatar' => $contact->avatar,
                        'tags'   => $contact->tags ?? [],
                    ] : null,
                ];
            })
            ->filter()
            ->values();

        return response()->json($conversations);
    }

    /** GET /api/conversations/{id}/messages */
    public function messages(string $id)
    {
        $conversation = Conversation::findOrFail($id);

        // Reset unread
        $conversation->unread_count = 0;
        $conversation->save();

        $messages = Message::where('conversation_id', $id)
            ->orderBy('timestamp', 'asc')
            ->get()
            ->map(fn($m) => [
                'id'        => (string) $m->_id,
                'text'      => $m->text,
                'direction' => $m->direction,
                'timestamp' => $m->timestamp?->toIso8601String(),
            ]);

        $contact = Contact::where('sender_id', $conversation->sender_id)->first();

        return response()->json([
            'conversation' => [
                'id'        => (string) $conversation->_id,
                'sender_id' => $conversation->sender_id,
                'channel'   => $conversation->channel,
            ],
            'contact' => $contact ? [
                'name'   => $contact->name,
                'avatar' => $contact->avatar,
                'tags'   => $contact->tags ?? [],
            ] : null,
            'messages' => $messages,
        ]);
    }

    /** POST /api/conversations/{id}/reply */
    public function reply(Request $request, string $id)
    {
        $request->validate(['message' => 'required|string|max:2000']);

        $conversation = Conversation::findOrFail($id);

        $text     = $request->input('message');
        $senderId = $conversation->sender_id;

        // Send to mock server
        try {
            $response = Http::withoutVerifying()->withHeaders([
                'X-Api-Key' => config('services.mock_api_token'),
            ])->timeout(10)->post(config('services.mock_server_url') . '/send', [
                'sender_id' => $senderId,
                'message'   => $text,
            ]);

            if ($response->successful()) {
                Log::info('[AUTOREPLY] /send OK for ' . $senderId . ' => ' . $response->body());
                error_log("\n[MOCK SERVER] Response for $senderId: " . $response->body());
            } else {
                Log::warning('[AUTOREPLY] /send FAILED ' . $response->status() . ': ' . $response->body());
                error_log("\n[ERR] Mock server returned " . $response->status() . " for $senderId");
            }
        } catch (\Throwable $e) {
            Log::error('[AUTOREPLY] Reply send error: ' . $e->getMessage());
            error_log("\n[ERR] API connection error: " . $e->getMessage());
        }

        // Store outbound message locally
        $msg = Message::create([
            'conversation_id' => $id,
            'sender_id'       => 'me',
            'text'            => $text,
            'direction'       => 'outbound',
            'channel'         => $conversation->channel,
            'timestamp'       => now(),
        ]);

        $conversation->last_message    = $text;
        $conversation->last_message_at = now();
        $conversation->save();

        return response()->json([
            'id'        => (string) $msg->_id,
            'text'      => $msg->text,
            'direction' => 'outbound',
            'timestamp' => $msg->timestamp->toIso8601String(),
        ]);
    }
}
