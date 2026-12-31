<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserRating;
use App\Models\User;

class UserRatingController extends Controller
{
    /**
     * Submit a rating for a seller.
     */
    public function rate(Request $request)
    {
        $request->validate([
            'seller_id' => 'required|exists:users,id',
            'rating' => 'required|integer|min:1|max:5',
        ]);

        $rater = auth()->user();
        $sellerId = $request->input('seller_id');
        $ratingValue = $request->input('rating');

        if ($rater->id == $sellerId) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot rate yourself.'
            ], 400);
        }

        if (!$rater->boughtFrom(User::findOrFail($sellerId))) {
            return response()->json([
                'success' => false,
                'message' => 'You can only rate a seller after you buy something from them.'
            ], 403);
        }

        // Update existing rating if it exists, otherwise create new
        $rating = UserRating::updateOrCreate(
            ['rater_id' => $rater->id, 'seller_id' => $sellerId],
            ['rating' => $ratingValue]
        );

        return response()->json([
            'success' => true,
            'message' => 'Rating submitted successfully!',
            'rating' => $rating->rating
        ]);
    }

    /**
     * Fetch average rating for a user.
     */
    public function averageRating($userId)
    {
        $user = User::findOrFail($userId);
        $average = $user->ratingsReceived()->avg('rating');

        return response()->json([
            'user_id' => $user->id,
            'average_rating' => round($average, 2),
            'total_ratings' => $user->ratingsReceived()->count()
        ]);
    }

    /**
     * Optional: Get all ratings given by the current user
     */
    public function myRatings()
    {
        $user = auth()->user();
        $ratings = $user->ratingsGiven()->with('seller:id,username')->get();

        return response()->json($ratings);
    }
}