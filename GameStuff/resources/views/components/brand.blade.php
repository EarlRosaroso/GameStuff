@props(['href'])

{{-- public/favicon.svg is this drawing with a red centre --}}
<a class="brand" href="{{ $href }}">
    <svg aria-hidden="true" width="34" height="34" viewBox="0 0 32 32"><path d="M26 9.8 16 4 5.6 10v12L16 28l10.4-6v-6H17" fill="none" stroke="#e0294d" stroke-width="5"/><path d="m16 12.6 3.4 3.4-3.4 3.4-3.4-3.4Z" fill="#fff"/></svg>
    <span>Game<b>Stuff</b></span>
</a>
