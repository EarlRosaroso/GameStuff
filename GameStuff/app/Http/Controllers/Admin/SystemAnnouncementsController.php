<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notification;

class SystemAnnouncementsController extends Controller
{
    // Show only admin-created announcements
    public function index()
    {
        // Show only system notifications that were received by admins
        $systemAnnouncements = Notification::where('type', 'system')
            ->whereHas('user', function ($query) {
                $query->where('is_admin', 1); // ✅ Only notifications for admin users
            })
            ->latest()
            ->get();

        return view('admin.system-announcements', compact('systemAnnouncements'));
    }

    // Save + broadcast new system announcement
    public function store(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:255',
        ]);

        // ✅ 1. Create MAIN announcement for admin only
        $mainAnnouncement = Notification::create([
            'user_id' => auth()->id(), // admin creator
            'type'    => 'system',
            'data'    => json_encode([
                'message' => $request->message
            ]),
            'is_read' => false,
        ]);

        // ✅ 2. Create notifications for all NON-admin users
        $users = \App\Models\User::where('is_admin', 0)->get();

        foreach ($users as $user) {
            $notif = Notification::create([
                'user_id' => $user->id,
                'type'    => 'system',
                'data'    => json_encode([
                    'message'   => $request->message,
                    'system_id' => $mainAnnouncement->id
                ]),
                'is_read' => false,
            ]);

            // ✅ 3. Emit to Socket.IO server in the SAME format as your auction code
            try {
                \Illuminate\Support\Facades\Http::post('http://localhost:3000/emit-system', [
                    'userId' => $user->id,
                    'type'   => $notif->type,
                    'payload'=> json_decode($notif->data, true),
                ]);
            } catch (\Exception $e) {
                \Log::error("Failed to emit system announcement: " . $e->getMessage());
            }
        }

        return back()->with('success', 'System announcement sent!');
    }
}
