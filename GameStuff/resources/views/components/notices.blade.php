@if (session('success'))
    <p class="notice" role="status">{{ session('success') }}</p>
@endif
@if (session('error') || $errors->any())
    <div class="notice error" role="alert">
        @foreach (array_filter([session('error'), ...$errors->all()]) as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
