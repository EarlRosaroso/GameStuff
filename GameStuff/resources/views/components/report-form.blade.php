@props(['title', 'types', 'reportedUser' => null])

{{-- The slot is the text below the title --}}
<div class="sign-in stack">
    <header class="balance calm stack">
        <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M6 21V4h12l-3 4 3 4H6"/></svg>
        <h1>{{ $title }}</h1>
        {{ $slot }}
    </header>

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

    <form class="panel" method="POST" action="{{ route('reports.store') }}" id="reportForm" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($reportedUser)
            <input type="hidden" name="reported_user_id" value="{{ $reportedUser->id }}">
        @endif
        <div>
            <label class="filter-label" for="type">Report type</label>
            <select class="filter-select" id="type" name="type" required aria-describedby="typeError" data-error="Please select a report type">
                <option value="">Select a report type</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="form-errors" id="typeError"></p>
        </div>
        <div>
            <label class="filter-label" for="description">What happened?</label>
            <textarea class="filter-input" id="description" name="description" rows="5" required
                aria-describedby="descriptionHint descriptionError" data-error="Please describe what happened">{{ old('description') }}</textarea>
            <p class="muted" id="descriptionHint">Include the date, the time and anything else that helps us check it.</p>
            <p class="form-errors" id="descriptionError"></p>
        </div>
        <div>
            <label class="filter-label" for="image">Screenshot or other image</label>
            <input type="file" class="filter-input" id="image" name="image" accept="image/jpeg,image/png,image/gif" required
                aria-describedby="imageHint imageError" data-error="Please select an image">
            <p class="muted" id="imageHint">JPG, PNG or GIF, 2 MB at most.</p>
            <p class="form-errors" id="imageError" role="alert"></p>
        </div>
        <p class="form-errors" id="reportError" role="alert"></p>
        <div class="button-row">
            <button type="submit" class="btn primary" autocomplete="off">Send report</button>
            <button type="reset" class="btn">Reset</button>
        </div>
    </form>
</div>

<x-modal id="reportSent" title="Report sent" :data-next="$reportedUser ? route('user.dashboard') : null">
    <p id="reportMessage"></p>
    <div class="modal-buttons">
        <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">OK</button>
    </div>
</x-modal>

<script>
    const reportForm = document.getElementById('reportForm');
    const reportError = document.getElementById('reportError');
    const reportSent = document.getElementById('reportSent');
    const descriptionInput = document.getElementById('description');
    const imageInput = document.getElementById('image');

    // The server refuses a text of only spaces
    descriptionInput.addEventListener('input', () => {
        descriptionInput.setCustomValidity(descriptionInput.value.trim() ? '' : descriptionInput.dataset.error);
    });

    imageInput.addEventListener('change', () => {
        const file = imageInput.files[0];
        let problem = '';
        if (file && !imageInput.accept.split(',').includes(file.type)) problem = 'Please select a JPG, PNG or GIF image';
        else if (file?.size > 2 * 1024 * 1024) problem = 'The image is larger than 2 MB. Please select a smaller one';
        imageInput.setCustomValidity(problem);
        checkField(imageInput);
    });

    reportForm.addEventListener('reset', () => {
        reportError.textContent = '';
        reportForm.querySelectorAll('[data-error]').forEach((input) => {
            input.setCustomValidity('');
            showFieldError(input, '');
        });
    });

    reportSent.addEventListener('close', () => {
        if (reportSent.dataset.next) location.href = reportSent.dataset.next;
    });

    reportForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!checkForm(reportForm)) return;

        const button = reportForm.querySelector('[type=submit]');
        const label = button.textContent;
        button.disabled = true;
        button.textContent = 'Sending...';
        reportError.textContent = '';
        try {
            const res = await fetch(reportForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(reportForm)
            });
            const data = await res.json().catch(() => null);
            if (res.ok && data?.success) {
                document.getElementById('reportMessage').textContent = data.message;
                reportSent.showModal();
                reportForm.reset(); // after the dialog took the focus, or the empty field would show its error
            } else if ([401, 419].includes(res.status)) {
                reportError.textContent = 'Your report was not sent. Your session has expired. Copy your text, reload the page and try again.';
            } else {
                for (const [name, [message]] of Object.entries(data?.errors ?? { form: ['Please try again.'] })) {
                    const input = reportForm.elements[name];
                    if (input?.dataset.error) showFieldError(input, message);
                    else reportError.textContent = `Your report was not sent. ${message}`;
                }
                reportForm.querySelector('[aria-invalid=true]')?.focus();
            }
        } catch (err) {
            console.error('Report request error:', err);
            reportError.textContent = 'Your report was not sent. Network error. Please try again.';
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    });
</script>
{{-- After the script above: its submit handler skips a form that is already handled --}}
<script src="{{ asset('js/sign-in.js') }}"></script>
