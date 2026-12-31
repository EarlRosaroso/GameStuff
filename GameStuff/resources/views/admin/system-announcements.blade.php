<x-layout title="Announcements - GameStuff">
    <h1>Announcements</h1>
    <x-notices />

    <form class="panel" action="{{ route('admin.system-announcements.store') }}" method="POST" autocomplete="off" novalidate>
        @csrf
        <div>
            <label class="filter-label" for="message">New announcement</label>
            <textarea class="filter-input" id="message" name="message" rows="4" maxlength="255" required
                aria-describedby="messageHint messageError" data-error="Please enter a message">{{ old('message') }}</textarea>
            <p class="muted" id="messageHint">All users get this message as a notification. 255 characters at most.</p>
            <p class="form-errors" id="messageError"></p>
        </div>
        <div class="button-row">
            <button type="submit" class="btn primary" data-busy="Sending...">Send announcement</button>
        </div>
    </form>

    <div class="listing-header">
        <h2>Sent announcements ({{ number_format($systemAnnouncements->count()) }})</h2>
    </div>
    @if ($systemAnnouncements->isEmpty())
        <div class="empty-state">
            <h3>No announcements</h3>
            <p>No announcements have been sent yet.</p>
        </div>
    @else
        <table class="data-table stacked" id="announcements">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Message</th>
                    <th scope="col">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($systemAnnouncements as $announcement)
                    @php
                        // store() encodes the data once more than the model does, so it can be a string
                        $data = is_string($announcement->data) ? json_decode($announcement->data, true) : $announcement->data;
                    @endphp
                    <tr>
                        <td data-label="ID">#{{ $announcement->id }}</td>
                        <td data-label="Message">{{ $data['message'] ?? 'No message' }}</td>
                        <td data-label="Date">{{ $announcement->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
