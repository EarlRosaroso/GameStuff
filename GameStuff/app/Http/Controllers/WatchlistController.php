<?php

namespace App\Http\Controllers;

use App\Models\AuctionItem;
use App\Models\MarketItem;
use Illuminate\Http\Request;

class WatchlistController extends Controller
{
    /** The watched items that are on the market now. The others stay saved: an auction can be relisted */
    public function index()
    {
        $watched = auth()->user()->watchlist()
            ->where(fn ($query) => $query
                ->whereHas('marketItem', fn ($items) => $items->listed())
                ->orWhereHas('auctionItem', fn ($items) => $items->listed()))
            ->with(['marketItem.user.profile', 'auctionItem.user.profile'])
            ->latest('id')
            ->paginate(24);

        if ($watched->currentPage() > $watched->lastPage()) { // items were sold or removed since
            return redirect($watched->url($watched->lastPage()));
        }

        return view('user.watchlist', compact('watched'));
    }

    public function update(Request $request, string $type, $id)
    {
        $watch = $request->validate(['watch' => 'required|boolean'])['watch'];
        $item = ($type === 'auction' ? AuctionItem::class : MarketItem::class)::findOrFail($id);
        $watchlist = $request->user()->watchlist();

        if (!$watch) {
            $watchlist->where("{$type}_item_id", $item->id)->delete();
        } else {
            abort_if($item->user_id === $request->user()->id, 403, 'You cannot watch your own listing.');
            $watchlist->createOrFirst(["{$type}_item_id" => $item->id]);
        }

        return response()->noContent();
    }
}
