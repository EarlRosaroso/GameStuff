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

    /** Read only: history and the messages missed while disconnected */
    public function history(Request $request, User $user)
    {
        $data = $request->validate(['before' => 'nullable|integer', 'after' => 'nullable|integer']);

        return response()->json($this->conversation($user, $data['before'] ?? null, $data['after'] ?? null));
    }

    /** Up to 50 messages with this person, oldest first, and whether there are more in that direction */
    private function conversation(User $user, ?int $before = null, ?int $after = null): array
    {
        $me = auth()->id();

        // Grouped, so that the id conditions apply to both directions
        $messages = Message::where(fn ($query) => $query
                ->where(fn ($sent) => $sent->where('sender_id', $me)->where('receiver_id', $user->id))
                ->orWhere(fn ($received) => $received->where('sender_id', $user->id)->where('receiver_id', $me)))
            ->when($before !== null, fn ($query) => $query->where('id', '<', $before))
            ->when($after !== null, fn ($query) => $query->where('id', '>', $after))
            ->orderBy('id', $after === null ? 'desc' : 'asc')
            ->limit(51)
            ->get();
        $page = $messages->take(50);

        return [
            'messages' => ($after === null ? $page->reverse() : $page)->values()->map(function ($msg) use ($me) {
                $mine = $msg->sender_id == $me;
                $created = \Carbon\Carbon::parse($msg->created_at);
                $day = $created->isToday() ? 'Today' : ($created->isYesterday() ? 'Yesterday' : $created->format('M d'));
                $seenAt = $mine && $msg->seen_at ? \Carbon\Carbon::parse($msg->seen_at) : null;

                return [
                    'id' => $msg->id,
                    'mine' => $mine,
                    'text' => $msg->message,
                    'time' => $day . $created->format(' H:i'),
                    'seen' => $seenAt ? '· Seen at ' . ($seenAt->isToday() ? 'Today' : $seenAt->format('M d')) . $seenAt->format(' H:i') : '',
                ];
            }),
            'more' => $messages->count() > 50,
        ];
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

        ['messages' => $messages, 'more' => $more] = $this->conversation($recipient);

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
            'messages' => $messages,
            'more' => $more,
            'blockedMe' => $blockedMe,           // recipient blocked me
            'blockedByMe' => $blockedByMe,       // I blocked recipient
            'senderIsMuted' => $senderIsMuted    // disables input if I'm muted
        ]);
    }
}
