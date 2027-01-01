<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuctionItem;
use App\Models\MarketItem;
use App\Models\Profile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $profile = $user->profile ?? new Profile();

        // Add cache busting timestamp for images
        if ($profile->profile_picture) {
            $profile->image_timestamp = $profile->updated_at->timestamp;
        }

        $listings = $this->listings($user);

        return view('user.profile.profile', compact('user', 'profile', 'listings'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        
        $request->validate([
            'profile_picture' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif',
                'max:5120'
            ],
            'bio' => 'nullable|string|max:1000',
            'location' => 'nullable|string|max:255',
        ], [
            'profile_picture.max' => 'The profile picture must not exceed 5MB in size.',
            'profile_picture.mimes' => 'The profile picture must be a JPG, PNG, or GIF image.',
            'profile_picture.image' => 'The file must be an image.',
        ]);

        // Get or create profile
        $profile = $user->profile;
        
        if (!$profile) {
            $profile = new Profile();
            $profile->user_id = $user->id;
        }

        // Store old image path for cleanup
        $oldImagePath = $profile->profile_picture;

        // Update basic fields
        $profile->bio = $request->input('bio', $profile->bio);
        $profile->location = $request->input('location', $profile->location);

        // Handle profile picture upload
        if ($request->hasFile('profile_picture')) {
            try {
                // Delete old image if exists
                if ($oldImagePath && Storage::disk('public')->exists($oldImagePath)) {
                    Storage::disk('public')->delete($oldImagePath);
                }
                
                // Store new image with unique name
                $file = $request->file('profile_picture');
                // From the content: a real image named x.html would be served as a web page
                $filename = 'profile-' . $user->id . '-' . time() . '.' . $file->extension();
                $path = $file->storeAs('profile-pictures', $filename, 'public');
                
                $profile->profile_picture = $path;
                
            } catch (\Exception $e) {
                report($e);

                return redirect()->back()->withErrors([
                    'profile_picture' => 'The picture could not be uploaded. Please try again.'
                ]);
            }
        }

        // Save the profile
        $profile->save();

        // Clear any cached versions
        $cacheBuster = time();

        return redirect()->route('user.profile')->with([
            'status' => 'Profile updated successfully.',
            'cache_buster' => $cacheBuster
        ]);
    }

    public function showPublic($username)
    {
        $user = \App\Models\User::where('username', $username)->firstOrFail();
        $profile = $user->profile;

        if ($profile && $profile->profile_picture) {
            $profile->image_timestamp = $profile->updated_at->timestamp;
        }

        $listings = $this->listings($user);

        return view('user.profile.profile', compact('user', 'profile', 'listings'));
    }

    /** What a buyer can buy or bid on from this user now: market items, then auctions, newest first */
    private function listings($user)
    {
        $onSale = fn ($query) => $query->with('user.profile')
            ->notTakenDown()
            ->where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->where('trade_locked_until', '<', now())
            ->latest();

        return $onSale(MarketItem::query())->get()->concat(
            $onSale(AuctionItem::query())->where('listing_status', 1)->where('end_time', '>', now())->get()
        );
    }

    public function removePicture()
    {
        $user = auth()->user();
        $profile = $user->profile;
        
        if ($profile && $profile->profile_picture) {
            $path = $profile->profile_picture;

            // Save first: a failed save must not leave the profile pointing at a deleted file
            $profile->profile_picture = null;
            $profile->save();
            if (!Storage::disk('public')->delete($path)) {
                Log::error('A removed profile picture is still on the disk', ['path' => $path]);
            }

            return redirect()->route('user.profile')->with('status', 'Your profile picture was removed.');
        }
        
        return redirect()->route('user.profile')->withErrors(['error' => 'You have no profile picture to remove.']);
    }
}