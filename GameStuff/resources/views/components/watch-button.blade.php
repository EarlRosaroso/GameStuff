@props(['item', 'card' => false])

{{-- Not for admins: they have no watchlist page, and their notifications page shows only reports and cash-outs --}}
@if (auth()->check() && !auth()->user()->is_admin && auth()->id() !== $item->user_id && !$item->is_sold && !$item->processing)
    @php($name = $card ? "{$item->name} " : '')
    <form @class(['watch-form', 'on-card' => $card]) method="POST"
        action="{{ route('watchlist.update', [$item instanceof \App\Models\AuctionItem ? 'auction' : 'market', $item->id]) }}">
        @csrf
        {{-- The value is what a press does: 1 adds, 0 removes. The styles and watchlist.js use it too --}}
        <button name="watch" value="{{ auth()->user()->watches($item) ? 0 : 1 }}" class="{{ $card ? 'icon-btn' : 'btn' }}">
            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M6 4h12v16l-6-4-6 4V4Z"/></svg>
            <span @class(['visually-hidden' => $card])>
                <span class="watch-add">Add {{ $name }}to watchlist</span>
                <span class="watch-remove">Remove {{ $name }}from watchlist</span>
            </span>
        </button>
    </form>
@endif
