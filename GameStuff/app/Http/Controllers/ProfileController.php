<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Profile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image; // Add this if you want image optimization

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

        return view('user.profile.profile', compact('user', 'profile'));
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
                
                // Optional: Optimize image
                // $image = Image::make(storage_path('app/public/' . $path));
                // $image->fit(300, 300)->save(); // Resize to 300x300
                
                $profile->profile_picture = $path;
                
            } catch (\Exception $e) {
                return redirect()->back()->withErrors([
                    'profile_picture' => 'Failed to upload image: ' . $e->getMessage()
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

        return view('user.profile.profile', compact('user', 'profile'));
    }

    // Add method to remove profile picture
    public function removePicture(Request $request)
    {
        $user = auth()->user();
        $profile = $user->profile;
        
        if ($profile && $profile->profile_picture) {
            // Delete file from storage
            if (Storage::disk('public')->exists($profile->profile_picture)) {
                Storage::disk('public')->delete($profile->profile_picture);
            }
            
            // Remove from database
            $profile->profile_picture = null;
            $profile->save();
            
            return redirect()->route('user.profile')->with('status', 'Profile picture removed successfully.');
        }
        
        return redirect()->route('user.profile')->withErrors(['error' => 'No profile picture to remove.']);
    }
}