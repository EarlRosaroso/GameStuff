<?php

namespace App\Services;

use App\Models\AuctionItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters, order and pages of one market list, from the address. The address can hold anything: bad values are ignored.
 */
class MarketFilters
{
    public const GAMES = ['570' => 'Dota 2', '730' => 'Counter-Strike 2'];
    public const TYPES = ['market' => 'Market items', 'auction' => 'Auction items'];
    public const SORTS = [
        'newest' => 'Newest first',
        'price-low' => 'Price: low to high',
        'price-high' => 'Price: high to low',
        'name' => 'Name: A to Z',
    ];

    public readonly string $game;
    public readonly string $type;
    public readonly string $price;
    public readonly string $sort;
    public readonly string $search;

    /**
     * @param string $section the id on the page that the links of this list go to
     * @param string $prefix  keeps two lists on one page apart, like market_game and auction_game
     */
    public function __construct(private Request $request, public readonly string $section, public readonly string $prefix = '')
    {
        $value = fn ($name) => is_string($value = $request->query($prefix . $name)) ? mb_scrub($value) : '';

        $this->game = isset(self::GAMES[$value('game')]) ? $value('game') : '';
        $this->type = isset(self::TYPES[$value('type')]) ? $value('type') : '';
        $this->sort = isset(self::SORTS[$value('sort')]) ? $value('sort') : 'newest';
        $this->search = mb_substr($value('search'), 0, 255);
        // Like 1-100, 50- or -100. Cards show commas, so they are allowed too
        $price = str_replace(',', '', $value('price'));
        $this->price = preg_match('/^(\d{1,18}\s*-\s*(\d{1,18})?|-\s*\d{1,18})$/D', $price) ? $price : '';
    }

    public function active(): bool
    {
        return $this->game . $this->type . $this->price . $this->search !== '';
    }

    /**
     * Keep the matching items. Adds the amount that the card shows, and the kind of listing.
     */
    public function apply(Builder $items, array $columns = ['*']): Builder
    {
        [$listing, $amount] = $items->getModel() instanceof AuctionItem
            ? ['auction', 'CASE WHEN highest_bidder_id IS NULL THEN starting_bid ELSE current_bid END']
            : ['market', 'price'];
        [$min, $max] = array_map('trim', explode('-', $this->price ?: '-'));

        return $items->select($columns)
            ->selectRaw("$amount AS amount, '$listing' AS listing")
            ->when($this->game !== '', fn ($query) => $query->where('appid', $this->game))
            ->when($min !== '', fn ($query) => $query->whereRaw("$amount >= ?", [(int) $min]))
            ->when($max !== '', fn ($query) => $query->whereRaw("$amount <= ?", [(int) $max]))
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%' . addcslashes($this->search, '%_\\') . '%'));
    }

    /**
     * One page of a query from apply(), in the chosen order
     */
    public function paginate(Builder $items): LengthAwarePaginator
    {
        [$column, $direction] = [
            'newest' => ['created_at', 'desc'],
            'price-low' => ['amount', 'asc'],
            'price-high' => ['amount', 'desc'],
            'name' => ['name', 'asc'],
        ][$this->sort];

        // The last two make the order complete, so no item is on two pages
        $items->orderBy($column, $direction)->orderByDesc('listing')->orderByDesc('id');

        $load = fn ($page = null) => $items->paginate(24, ['*'], "{$this->prefix}page", $page);
        $pages = $load();
        if ($pages->currentPage() > $pages->lastPage()) { // items were sold since
            $pages = $load($pages->lastPage());
        }

        return $pages->withQueryString()->fragment($this->section);
    }

    /**
     * The address of the first page with these filters changed; null removes one. Everything else in it stays.
     * It always names the page, so the market page sees that a link of the list led to it.
     */
    public function url(array $changes): string
    {
        $query = [];
        foreach ($changes + ['page' => 1] as $name => $value) {
            $query[$this->prefix . $name] = $value;
        }

        return $this->request->fullUrlWithQuery($query) . "#{$this->section}";
    }

    public function clearUrl(): string
    {
        return $this->url(array_fill_keys(['game', 'type', 'price', 'sort', 'search'], null));
    }
}
