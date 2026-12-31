<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MarketItem;
use App\Models\AuctionItem;
use Illuminate\Support\Facades\Log;

class UserListingController extends Controller
{
    // Shows market listings in Market Listings page
    public function showMarketListings()
    {
        $user = auth()->user();
        $now = now();

        // Active items: trade_locked_until <= now OR NULL
        $activeItems = MarketItem::where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->notTakenDown()
            ->where(function($q) use ($now) {
                $q->whereNull('trade_locked_until')
                ->orWhere('trade_locked_until', '<=', $now);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        // Inactive items: trade_locked_until > now, or taken down by an admin
        $inactiveItems = MarketItem::where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->where(function($q) use ($now) {
                $q->where('trade_locked_until', '>', $now)
                ->orWhereNotNull('takedown_reason');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return view('user.market-listings', compact('activeItems', 'inactiveItems'));
    }

    public function updatePrice(Request $request, $id)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'price' => 'required|numeric|min:1',
        ]);

        try {
            $item = MarketItem::where('id', $id)
                ->where('user_id', $user->id)
                ->notTakenDown()
                ->first();

            if (! $item) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Item not found.'], 404);
                }
                return back()->with('error', 'Item not found.');
            }

            // Prevent changing price of sold items
            if ((int) $item->is_sold === 1) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Cannot change price of a sold item.'], 400);
                }
                return back()->with('error', 'Cannot change price of a sold item.');
            }

            $item->price = (int) $validated['price'];
            $item->save();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Price updated successfully.',
                    'data' => ['id' => $item->id, 'price' => $item->price]
                ]);
            }

            return back()->with('success', 'Price updated successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to update item price', [
                'item_id' => $id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Server error.'], 500);
            }
            return back()->with('error', 'Something went wrong. Try again later.');
        }
    }

    // Shows auction listings in Auction Listings page
    public function showAuctionListings()
    {
        $user = auth()->user();
        $now = now();

        // ✅ Active Listings
        $activeItems = AuctionItem::where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->where('listing_status', 1)
            ->where(function($q) use ($now) {
                $q->whereNull('trade_locked_until')
                ->orWhere('trade_locked_until', '<=', $now);
            })
            ->where('processing', 0) // not processing
            ->orderBy('created_at', 'desc')
            ->get();

        // ✅ Processing Listings
        $processingItems = AuctionItem::where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->where('processing', 1) // ITEM IS STILL BEING HANDLED
            ->orderBy('created_at', 'desc')
            ->get();

        // ✅ Inactive Listings (not processing + trade-locked or listing_status = 0)
        $inactiveItems = AuctionItem::where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->where('processing', 0)
            ->where(function($q) use ($now) {
                $q->where('trade_locked_until', '>', $now)
                ->orWhere('listing_status', 0);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return view('user.auction-listings', compact('activeItems', 'inactiveItems', 'processingItems'));
    }

    public function updateStartingBid(Request $request, $id)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'starting_bid' => 'required|numeric|min:1',
        ]);

        try {
            $item = AuctionItem::where('id', $id)
                ->where('user_id', $user->id)
                ->notTakenDown()
                ->first();

            if (! $item) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Item not found.'], 404);
                }
                return back()->with('error', 'Item not found.');
            }

            // ❌ Removed restriction that only active listings can be updated
            // ✅ But still prevent modifying sold items
            if ((int) $item->is_sold === 1) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Cannot change starting bid of a sold item.'], 400);
                }
                return back()->with('error', 'Cannot change starting bid of a sold item.');
            }

            // ✅ Allow updating even if listing_status = false (inactive)
            // Bids are compared with current_bid. Checked in the update so a bid cannot slip in
            AuctionItem::where('id', $item->id)->notTakenDown()->whereNull('highest_bidder_id')->update([
                'starting_bid' => (int) $validated['starting_bid'],
                'current_bid'  => (int) $validated['starting_bid'],
            ]);
            $item->refresh();

            if ((int) $item->starting_bid !== (int) $validated['starting_bid']) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Cannot change starting bid after a bid was placed.'], 400);
                }
                return back()->with('error', 'Cannot change starting bid after a bid was placed.');
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Starting bid updated successfully.',
                    'data' => [
                        'id' => $item->id,
                        'starting_bid' => $item->starting_bid
                    ]
                ]);
            }

            return back()->with('success', 'Starting bid updated successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to update item starting bid', [
                'item_id' => $id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Server error.'], 500);
            }
            return back()->with('error', 'Something went wrong. Try again later.');
        }
    }

    public function relist(Request $request, $id)
    {
        $user = auth()->user();

        // ✅ Validate user input
        $request->validate([
            'starting_bid' => 'required|integer|min:1',
            'end_time'     => 'required|date|after_or_equal:' . now()->addDay(),
        ], [
            'end_time.after_or_equal' => 'Auction must end at least 24 hours from now.'
        ]);

        try {
            $item = AuctionItem::where('id', $id)
                ->where('user_id', $user->id)
                ->notTakenDown()
                ->first();

            if (! $item) {
                return back()->with('error', 'Item not found.');
            }

            // ✅ Must be inactive
            if ((int) $item->listing_status !== 0) {
                return back()->with('error', 'This item is already active.');
            }

            // ✅ Must not be trade-locked
            if ($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now())) {
                return back()->with('error', 'Item is still trade-locked and cannot be relisted.');
            }

            // ✅ Must have no bidders
            if ($item->highest_bidder_id !== null) {
                return back()->with('error', 'This item already has a bidder and cannot be relisted.');
            }

            // ✅ Must not be processing
            if ((int) $item->processing === 1) {
                return back()->with('error', 'This item is currently being processed.');
            }

            // ✅ Passed all checks — update only required fields
            // Repeat the checks in the update: after a double submit, a bid may have landed since the read
            $relisted = AuctionItem::where('id', $item->id)
                ->where('user_id', $user->id)
                ->where('listing_status', 0)
                ->where('processing', 0)
                ->notTakenDown()
                ->whereNull('highest_bidder_id')
                ->update([
                    'listing_status' => 1, // Active
                    'starting_bid'   => $request->starting_bid,
                    'current_bid'    => $request->starting_bid, // Reset bid to starting
                    'end_time'       => \Carbon\Carbon::parse($request->end_time),
                ]);

            if (!$relisted) {
                return back()->with('error', 'This item is already active.');
            }

            return back()->with('success', 'Auction relisted successfully.');

        } catch (\Exception $e) {
            \Log::error('Failed to relist auction item', [
                'item_id' => $id,
                'user_id' => $user->id,
                'error'   => $e->getMessage()
            ]);

            return back()->with('error', 'Something went wrong. Please try again later.');
        }
    }
}
