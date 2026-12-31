<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Message;
use App\Models\BlockedUser;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    public function index()
    {
        $userId = auth()->id();

        // One row per other person
        $conversations = Message::selectRaw('IF(sender_id = ?, receiver_id, sender_id) AS other_id, MAX(id) AS last_id,
                SUM(receiver_id = ? AND seen_at IS NULL) AS unread', [$userId, $userId])
            ->where(fn ($query) => $query->where('sender_id', $userId)->orWhere('receiver_id', $userId))
            ->groupBy('other_id')
            ->orderByDesc('last_id')
            ->paginate(20);

        $messages = Message::with(['sender.profile', 'receiver.profile'])->findMany($conversations->pluck('last_id'))->keyBy('id');

        return view('user.messages', compact('conversations', 'messages'));
    }

    public function show(User $user)
    {
        return view('user.message', [
            'otherUserId' => $user->id,
            'user' => $user,
            'userId' => auth()->id()
        ]);
    }

    public function showChat(User $user)
    {
        $authUser = auth()->user();

        // Reload both users from DB to ensure all columns are accurate
        $recipient = User::findOrFail($user->id);
        $sender = User::findOrFail($authUser->id);

        // Mark messages as seen
        Message::where('sender_id', $recipient->id)
            ->where('receiver_id', $sender->id)
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);

        $messages = Message::where(function ($query) use ($sender, $recipient) {
            $query->where('sender_id', $sender->id)
                ->where('receiver_id', $recipient->id);
        })->orWhere(function ($query) use ($sender, $recipient) {
            $query->where('sender_id', $recipient->id)
                ->where('receiver_id', $sender->id);
        })->orderBy('created_at')->get();

        // Block status
        $blockedMe = BlockedUser::where('user_id', $recipient->id)
            ->where('blocked_id', $sender->id)
            ->where('active', 1)
            ->exists() ? 1 : 0;

        $blockedByMe = BlockedUser::where('user_id', $sender->id)
            ->where('blocked_id', $recipient->id)
            ->where('active', 1)
            ->exists() ? 1 : 0;

        // Global mute only applies to sender
        $senderIsMuted = $sender->is_muted ?? 0;

        return view('user.message', [
            'chatUser' => $recipient,
            'authUserId' => $sender->id,
            'messages' => $messages,
            'blockedMe' => $blockedMe,           // recipient blocked me
            'blockedByMe' => $blockedByMe,       // I blocked recipient
            'senderIsMuted' => $senderIsMuted    // disables input if I'm muted
        ]);
    }
}
