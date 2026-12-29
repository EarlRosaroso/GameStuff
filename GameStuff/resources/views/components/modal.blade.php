@props(['id', 'title'])

{{-- Open it with showModal(): the browser then moves the focus in, closes it on Escape and moves the focus back --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}Title" {{ $attributes->class('modal') }} onclick="if (event.target === this) this.close()">
    <div class="modal-content">
        <h2 id="{{ $id }}Title">{{ $title }}</h2>
        {{ $slot }}
    </div>
</dialog>
