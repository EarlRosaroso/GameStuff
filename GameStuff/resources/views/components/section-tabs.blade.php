@props(['tabs', 'label'])

{{-- $tabs: the id of each .listing-section => [text, count or null]. The first one starts out open --}}
<div class="nav-row" role="group" aria-label="{{ $label }}">
    @foreach ($tabs as $id => [$text, $count])
        <button type="button" class="nav-btn" data-section="{{ $id }}" @if ($loop->first) aria-current="true" @endif>
            {{ $text }} @isset($count)(<span id="{{ $id }}-count">{{ $count }}</span>)@endisset
        </button>
    @endforeach
</div>

<script>
    document.querySelectorAll('[data-section]').forEach((tab, _, tabs) => tab.addEventListener('click', () => {
        tabs.forEach(other => {
            document.getElementById(other.dataset.section).classList.toggle('active', other === tab);
            if (other === tab) {
                other.setAttribute('aria-current', 'true');
            } else {
                other.removeAttribute('aria-current');
            }
        });
    }));
</script>
