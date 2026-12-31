@props(['seller'])

@php
    $averageRating = $seller->ratingsReceived()->avg('rating') ?? 0;
    $ratingCount = $seller->ratingsReceived()->count();
@endphp

{{-- The picture and the stars; the slot holds the name --}}
<div class="seller">
    <span class="icon-btn avatar" aria-hidden="true">
        {{ Str::upper(Str::substr($seller->username, 0, 1)) }}
        @if ($seller->profile?->profile_picture)
            <img src="{{ asset('storage/' . $seller->profile->profile_picture) }}" alt="" onerror="this.remove()">
        @endif
    </span>
    <div>
        {{ $slot }}
        <p>
            <span class="stars" aria-hidden="true">★★★★★<span id="sellerStars" style="width: {{ $averageRating * 20 }}%">★★★★★</span></span>
            <span id="sellerRating">{{ number_format($averageRating, 1) }}/5 ({{ $ratingCount }} {{ Str::plural('rating', $ratingCount) }})</span>
        </p>
    </div>
</div>
@if (auth()->check() && auth()->id() !== $seller->id && auth()->user()->boughtFrom($seller))
    <div role="group" aria-labelledby="rateLabel">
        <p id="rateLabel">Rate this seller:</p>
        <div class="button-row">
            @for ($i = 1; $i <= 5; $i++)
                <button type="button" class="icon-btn item-rate-star" data-rating="{{ $i }}" aria-label="{{ $i }} {{ Str::plural('star', $i) }}">{{ $i }} ★</button>
            @endfor
        </div>
        <p role="status" id="ratingStatus"></p>
    </div>
    <script>
        const sellerId = @json($seller->id);

        function loadRating() {
            fetch(`/user/${sellerId}/average-rating`)
                .then(res => res.json())
                .then(({ average_rating: average, total_ratings: total }) => {
                    document.getElementById('sellerStars').style.width = `${average * 20}%`;
                    document.getElementById('sellerRating').textContent =
                        `${average.toFixed(1)}/5 (${total} rating${total !== 1 ? 's' : ''})`;
                })
                .catch(err => console.error('Failed to load the rating:', err));
        }

        const starButtons = document.querySelectorAll('.item-rate-star');
        starButtons.forEach(button => button.addEventListener('click', () => {
            const status = document.getElementById('ratingStatus');
            starButtons.forEach(btn => btn.disabled = true);

            fetch('{{ route('user.rate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ rating: button.dataset.rating, seller_id: sellerId })
            })
                .then(res => res.json())
                .then(data => {
                    status.textContent = data.message || 'Error submitting rating.';
                    if (data.success) loadRating();
                })
                .catch(err => {
                    console.error(err);
                    status.textContent = 'Error submitting rating.';
                })
                .finally(() => starButtons.forEach(btn => btn.disabled = false));
        }));
    </script>
@endif
