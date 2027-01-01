<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // If user is admin → only show the admin types
        // If normal user → show everything EXCEPT the admin types
        if ($user->is_admin) {
            $notifications = Notification::where('user_id', $user->id)
                ->whereIn('type', Notification::ADMIN_TYPES)
                ->where('is_read', false)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();
        } else {
            $notifications = Notification::where('user_id', $user->id)
                ->where('is_read', false)
                ->whereNotIn('type', Notification::ADMIN_TYPES)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();
        }

        // Continue with your existing mapping logic
        $notifications = $notifications->map(function ($notif) {
            $data = is_array($notif->data) ? $notif->data : json_decode($notif->data, true);

            switch ($notif->type) {
                case 'message':
                    return [
                        'id' => $notif->id,
                        'type' => $notif->type,
                        'from_user_id' => $data['from_id'] ?? null,
                        'from_username' => $data['from_username'] ?? 'Unknown',
                        'message' => $data['message'] ?? null,
                        'link' => $data['link'] ?? null,
                        'created_at' => $notif->created_at->toDateTimeString(),
                    ]; 

                    case 'purchase':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'item_name' => $data['item_name'] ?? 'Unknown item',
                            'buyer_username' => $data['buyer_username'] ?? 'Unknown buyer',
                            'buyer_id' => $data['buyer_id'] ?? null,
                            'price' => $data['price'] ?? 0,
                            'message' => $data['message'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_bid':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'bidder' => $data['bidder'] ?? 'Unknown',
                            'bidder_id' => $data['bidder_id'] ?? null,
                            'amount' => $data['amount'] ?? 0,
                            'item' => $data['item'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'appid' => $data['appid'] ?? null,
                            'classid' => $data['classid'] ?? null,
                            'instanceid' => $data['instanceid'] ?? null,
                            'steam_asset_id' => $data['steam_asset_id'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_outbid':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'item' => $data['item'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'new_bidder' => $data['new_bidder'] ?? 'Unknown',
                            'new_bidder_id' => $data['new_bidder_id'] ?? null,
                            'new_amount' => $data['new_amount'] ?? 0,
                            'prev_amount' => $data['prev_amount'] ?? 0,
                            'appid' => $data['appid'] ?? null,
                            'classid' => $data['classid'] ?? null,
                            'instanceid' => $data['instanceid'] ?? null,
                            'steam_asset_id' => $data['steam_asset_id'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_closed':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'winner' => $data['winner'] ?? 'Unknown',
                            'winner_id' => $data['winner_id'] ?? null,
                            'amount' => $data['amount'] ?? 0,
                            'item' => $data['item'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_won':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'seller' => $data['seller'] ?? 'Unknown',
                            'seller_id' => $data['seller_id'] ?? null,
                            'amount' => $data['amount'] ?? 0,
                            'item' => $data['item'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_lost':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'winner' => $data['winner'] ?? 'Unknown',
                            'winner_id' => $data['winner_id'] ?? null,
                            'amount' => $data['amount'] ?? 0,
                            'item' => $data['item'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_end':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'winner' => $data['winner'] ?? 'Unknown',
                            'winner_id' => $data['winner_id'] ?? null,
                            'amount' => $data['amount'] ?? 0,
                            'item' => $data['item'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_end_seller':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'winner' => $data['winner'] ?? 'Unknown',
                            'winner_id' => $data['winner_id'] ?? null,
                            'amount' => $data['amount'] ?? 0,
                            'item' => $data['item'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'auction_purchase':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'winner' => $data['buyer_username'] ?? 'Unknown',
                            'winner_id' => $data['buyer_id'] ?? null,
                            'amount' => $data['price'] ?? 0,
                            'item' => $data['item_name'] ?? 'Unknown item',
                            'item_id' => $data['item_id'] ?? null,
                            'message' => $data['message'] ?? '',
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'listing_taken_down':
                    case 'auction_cancelled':
                    case 'auction_ending':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'listing' => $data['listing'] ?? null,
                            'item_id' => $data['item_id'] ?? null,
                            'message' => $data['message'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    case 'user_report':
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'report_id' => $data['report_id'] ?? null,
                            'reporter_id' => $data['reporter_id'] ?? null,
                            'reporter_name' => $data['reporter_name'] ?? 'Unknown user',
                            'report_type' => $data['report_type'] ?? 'Unknown',
                            'report_message' => $data['message'] ?? null, 
                            'report_link' => $data['report_link'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];

                    default:
                        return [
                            'id' => $notif->id,
                            'type' => $notif->type,
                            'message' => $data['message'] ?? null,
                            'created_at' => $notif->created_at->toDateTimeString(),
                        ];
                }
            });

        return response()->json($notifications);
    }

    public function markAsRead($id)
    {
        $notif = Notification::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$notif) {
            return response()->json(['error' => 'Notification not found'], 404);
        }

        $notif->is_read = true;
        $notif->save();

        return response()->json(['message' => 'Marked as read']);
    }

    public function save(Request $request)
    {
        $request->validate([
            'from_user_id' => 'required|exists:users,id',
            'message' => 'required|string|max:255',
        ]);

        $recipientId = auth()->id(); // current user is the recipient
        $fromUser = User::find($request->from_user_id);

        if (!$fromUser) {
            return response()->json(['error' => 'Sender not found'], 404);
        }

        // Delete previous notif from same sender (optional)
        Notification::where('user_id', $recipientId)
            ->where('type', 'message')
            ->whereRaw("JSON_EXTRACT(data, '$.from_id') = ?", [$fromUser->id])
            ->delete();

        Notification::create([
            'user_id' => $recipientId,
            'type' => 'message',
            'data' => [
                'from_id' => $fromUser->id,
                'from_username' => $fromUser->username,
                'message' => $request->message,
                'link' => "/user/{$fromUser->id}/message"
            ],
            'is_read' => false,
        ]);

        return response()->json(['status' => 'saved']);
    }

    public function markAllFromUser($userId)
    {
        DB::table('notifications')
            ->where('user_id', auth()->id())
            ->where('is_read', false)
            ->whereRaw("JSON_EXTRACT(data, '$.from_id') = ?", [$userId])
            ->update(['is_read' => true]);

        return response()->json(['status' => 'success']);
    }

    public function allNotifications()
    {
        $user = auth()->user();
        $notifications = $user->myNotifications()->latest()->get(); // plain query
        return view('user.view-notifications', compact('notifications'));
    }

    // Add this method to mark all notifications as read
    public function markAllAsRead()
    {
        try {
            $updated = Notification::where('user_id', auth()->id())
                ->where('is_read', false)
                ->update(['is_read' => true]);

            return response()->json([
                'success' => true,
                'message' => 'All notifications marked as read',
                'updated_count' => $updated
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'error' => 'The notifications could not be marked as read.'
            ], 500);
        }
    }
}