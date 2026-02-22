<?php

use App\Http\Controllers\WebhookController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

// Webhook - receives messages from poller (no CSRF)
Route::post('/webhook', [WebhookController::class, 'receive']);

// Conversations
Route::get('/conversations', [ConversationController::class, 'index']);
Route::get('/conversations/{id}/messages', [ConversationController::class, 'messages']);
Route::post('/conversations/{id}/reply', [ConversationController::class, 'reply']);

// Contacts
Route::get('/contacts/{senderId}', [ContactController::class, 'show']);
Route::post('/contacts/{senderId}/tags', [ContactController::class, 'updateTags']);
