<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    /** GET /api/contacts/{sender_id} */
    public function show(string $senderId)
    {
        $contact = Contact::where('sender_id', $senderId)->firstOrFail();
        return response()->json($contact);
    }

    /** POST /api/contacts/{sender_id}/tags */
    public function updateTags(Request $request, string $senderId)
    {
        $request->validate([
            'tags'   => 'required|array',
            'tags.*' => 'string|max:50',
        ]);

        $contact = Contact::where('sender_id', $senderId)->firstOrFail();
        $contact->tags = array_values(array_unique($request->input('tags')));
        $contact->save();

        return response()->json([
            'sender_id' => $contact->sender_id,
            'tags'      => $contact->tags,
        ]);
    }
}
