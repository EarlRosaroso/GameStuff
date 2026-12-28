<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\User;
use App\Models\Notification;
use App\Services\ChatServer;

class MessageApiController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'receiver_id' => 'required|integer|exists:users,id',
            'message' => 'required|string|max:1000',
        ]);

        // Check if sender is globally muted by admin
        $sender = $request->user();
        if ($sender->is_muted == 1) {
            return response()->json([
                'success' => false,
                'error' => 'You are muted by the admin and cannot send messages.'
            ], 403);
        }

        // Check block status
        $blockedBySender = \App\Models\BlockedUser::where('user_id', $sender->id)
            ->where('blocked_id', $validated['receiver_id'])
            ->where('active', 1)
            ->exists();

        $blockedByReceiver = \App\Models\BlockedUser::where('user_id', $validated['receiver_id'])
            ->where('blocked_id', $sender->id)
            ->where('active', 1)
            ->exists();

        if ($blockedBySender || $blockedByReceiver) {
            return response()->json([
                'success' => false,
                'error' => 'Message cannot be sent. Either you blocked this user or they blocked you.'
            ], 403);
        }

        // Create the message record
        $message = Message::create([
            'sender_id' => $sender->id,
            'receiver_id' => $validated['receiver_id'],
            'message' => $validated['message'],
        ]);

        $senderUsername = $sender->username;

        // Check if there's already an unread notification for this conversation
        $existing = Notification::where('user_id', $validated['receiver_id'])
            ->where('type', 'message')
            ->where('is_read', false)
            ->where('data->from_id', $sender->id)
            ->first();

        if ($existing) {
            // Update existing notification with latest message
            $existing->update([
                'data' => [
                    'from_id' => $sender->id,
                    'from_username' => $senderUsername,
                    'message' => $validated['message'],
                    'link' => url('/user/' . $sender->id . '/message'),
                ],
            ]);
        } else {
            // Create new notification
            Notification::create([
                'user_id' => $validated['receiver_id'],
                'type' => 'message',
                'data' => [
                    'from_id' => $sender->id,
                    'from_username' => $senderUsername,
                    'message' => $validated['message'],
                    'link' => url('/user/' . $sender->id . '/message'),
                ],
                'is_read' => false,
            ]);
        }

        ChatServer::emit('emit-chat-message', [
            'senderId' => $sender->id,
            'senderUsername' => $senderUsername,
            'receiverId' => (int) $message->receiver_id,
            'message' => $message->message,
        ]);

        return response()->json([
            'success' => true,
            'message_id' => $message->id,
            'created_at' => $message->created_at->toDateTimeString(),
        ]);
    }

    public function markAsSeen(Request $request)
    {
        $validated = $request->validate([
            'otherUserId' => 'required|integer|exists:users,id',
        ]);

        $now = now();

        Message::where('sender_id', $validated['otherUserId'])
            ->where('receiver_id', $request->user()->id)
            ->whereNull('seen_at')
            ->update(['seen_at' => $now]);

        ChatServer::emit('emit-chat-seen', [
            'seenBy' => $request->user()->id,
            'otherUserId' => (int) $validated['otherUserId'],
            'seenAt' => $now->toISOString(),
        ]);

        return response()->json(['success' => true]);
    }
}
