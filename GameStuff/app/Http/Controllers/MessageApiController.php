<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\User;
use App\Models\Notification;

class MessageApiController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'sender_id' => 'required|integer|exists:users,id',
            'receiver_id' => 'required|integer|exists:users,id',
            'message' => 'required|string|max:1000',
        ]);

        // Check if sender is globally muted by admin
        $sender = \App\Models\User::find($validated['sender_id']);
        if ($sender->is_muted == 1) {
            return response()->json([
                'success' => false,
                'error' => 'You are muted by the admin and cannot send messages.'
            ], 403);
        }

        // Check block status
        $blockedBySender = \App\Models\BlockedUser::where('user_id', $validated['sender_id'])
            ->where('blocked_id', $validated['receiver_id'])
            ->where('active', 1)
            ->exists();

        $blockedByReceiver = \App\Models\BlockedUser::where('user_id', $validated['receiver_id'])
            ->where('blocked_id', $validated['sender_id'])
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
            'sender_id' => $validated['sender_id'],
            'receiver_id' => $validated['receiver_id'],
            'message' => $validated['message'],
        ]);

        // Fetch sender's username from DB
        $senderUsername = $sender?->username ?? 'Unknown';

        // Check if there's already an unread notification for this conversation
        $existing = Notification::where('user_id', $validated['receiver_id'])
            ->where('type', 'message')
            ->where('is_read', false)
            ->where('data->from_id', $validated['sender_id'])
            ->first();

        if ($existing) {
            // Update existing notification with latest message
            $existing->update([
                'data' => [
                    'from_id' => $validated['sender_id'],
                    'from_username' => $senderUsername,
                    'message' => $validated['message'],
                    'link' => url('/user/' . $validated['sender_id'] . '/message'),
                ],
            ]);
        } else {
            // Create new notification
            Notification::create([
                'user_id' => $validated['receiver_id'],
                'type' => 'message',
                'data' => [
                    'from_id' => $validated['sender_id'],
                    'from_username' => $senderUsername,
                    'message' => $validated['message'],
                    'link' => url('/user/' . $validated['sender_id'] . '/message'),
                ],
                'is_read' => false,
            ]);
        }

        return response()->json([
            'success' => true,
            'message_id' => $message->id,
            'created_at' => $message->created_at->toDateTimeString(),
        ]);
    }

    public function markAsSeen(Request $request)
    {
        $validated = $request->validate([
            'userId' => 'required|integer|exists:users,id',
            'otherUserId' => 'required|integer|exists:users,id',
        ]);

        $now = now();

        Message::where('sender_id', $validated['otherUserId'])
            ->where('receiver_id', $validated['userId'])
            ->whereNull('seen_at')
            ->update(['seen_at' => $now]);

        // This event just triggers your custom Node.js socket logic
        event(new \App\Events\ChatSeenEvent(
            $validated['userId'],
            $validated['otherUserId'],
            $now
        ));

        return response()->json(['success' => true]);
    }
}
