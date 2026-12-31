@php
    $open = $reports->where('status', 0)->count();
    $typeLabel = fn ($type) => Str::limit(Str::ucfirst(str_replace('_', ' ', $type)), 40);
@endphp

<x-layout title="User reports - GameStuff">
    <h1>User reports</h1>
    <x-notices />

    @if ($reports->isEmpty())
        <div class="empty-state">
            <h2>No reports</h2>
            <p>There are no user reports right now.</p>
        </div>
    @else
        <div class="totals">
            <div><span class="muted">All reports</span> <strong class="stat-value">{{ number_format($reports->count()) }}</strong></div>
            <div><span class="muted">Open</span> <strong class="stat-value">{{ number_format($open) }}</strong></div>
            <div><span class="muted">Closed</span> <strong class="stat-value">{{ number_format($reports->count() - $open) }}</strong></div>
        </div>

        <div class="history-filter">
            <div>
                <label class="filter-label" for="search">Search</label>
                <input type="search" class="filter-input" id="search" autocomplete="off">
            </div>
            <div>
                <label class="filter-label" for="status">Status</label>
                <select class="filter-select" id="status" autocomplete="off">
                    <option value="">All</option>
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
            <div>
                <label class="filter-label" for="type">Type</label>
                <select class="filter-select" id="type" autocomplete="off">
                    <option value="">All</option>
                    @foreach ($reports->pluck('type')->unique()->sort() as $type)
                        <option value="{{ $type }}">{{ $typeLabel($type) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <table class="data-table stacked" id="reports">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Type</th>
                    <th scope="col">Sent by</th>
                    <th scope="col">Reported user</th>
                    <th scope="col">Description</th>
                    <th scope="col">Evidence</th>
                    <th scope="col">Date</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($reports as $report)
                    <tr data-type="{{ $report->type }}" data-status="{{ $report->status ? 'closed' : 'open' }}">
                        <td data-label="ID">#{{ $report->id }}</td>
                        <td data-label="Type">{{ $typeLabel($report->type) }}</td>
                        <td data-label="Sent by">
                            <div><strong>{{ $report->user?->username ?? 'Unknown' }}</strong> <span class="muted">#{{ $report->user_id }}</span></div>
                        </td>
                        <td data-label="Reported user">
                            @if ($report->reported_user_id)
                                <div><strong>{{ $report->reportedUser?->username ?? 'Unknown' }}</strong> <span class="muted">#{{ $report->reported_user_id }}</span></div>
                            @else
                                None
                            @endif
                        </td>
                        <td data-label="Description">
                            <button type="button" class="btn" data-id="{{ $report->id }}" data-description="{{ $report->description }}">Read</button>
                        </td>
                        <td data-label="Evidence">
                            @if ($report->image_url)
                                <a href="{{ route('admin.reports.image', $report->id) }}" target="_blank" rel="noopener">View image</a>
                            @else
                                None
                            @endif
                        </td>
                        <td data-label="Date">{{ $report->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                        <td data-label="Status">{{ $report->status ? 'Closed' : 'Open' }}</td>
                        <td data-label="Actions">
                            <div class="button-row">
                                @foreach (['reply' => 'Reply', 'close' => 'Close'] as $action => $label)
                                    <button type="button" class="btn" data-action="{{ $action }}" data-id="{{ $report->id }}"
                                        data-url="{{ route($action === 'reply' ? 'reports.respond' : 'reports.resolve', $report->id) }}"
                                        data-from="{{ $report->user?->username ?? 'Unknown' }}" @disabled($report->status)>{{ $label }}</button>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div role="status"><p class="empty-state hidden" id="noMatches">No reports match your search and filters.</p></div>

        <x-modal id="description" title="Description">
            <p class="muted" id="descriptionReport"></p>
            <p class="bubble-text" id="descriptionText"></p>
            <div class="modal-buttons">
                <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">OK</button>
            </div>
        </x-modal>

        <x-modal id="reply" title="Reply to report">
            <p id="replyReport"></p>
            <form class="stack" id="replyForm" method="POST" autocomplete="off" novalidate>
                @csrf
                <input type="hidden" name="report_id" value="{{ old('report_id') }}">
                <div>
                    <label class="filter-label" for="message">Message</label>
                    <textarea class="filter-input" id="message" name="message" rows="6" required
                        aria-describedby="messageHint messageError" data-error="Please enter a message">{{ old('message') }}</textarea>
                    <p class="muted" id="messageHint">The user gets this text by email.</p>
                    <p class="form-errors" id="messageError">{{ old('report_id') ? session('error', $errors->first('message')) : '' }}</p>
                </div>
                <div class="modal-buttons">
                    <button type="submit" class="modal-btn primary" data-busy="Sending...">Send reply</button>
                    <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
                </div>
            </form>
        </x-modal>

        <x-modal id="close" title="Close report?">
            <p id="closeReport"></p>
            <p>You can't reply to a closed report or open it again.</p>
            <form class="modal-buttons" id="closeForm" method="POST">
                @csrf
                <button type="submit" class="modal-btn primary" data-busy="Closing...">Close report</button>
                <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
            </form>
        </x-modal>

        <script>
            const byId = (id) => document.getElementById(id);
            const rows = [...document.querySelectorAll('#reports tbody tr')];
            const replyForm = byId('replyForm');

            function filterReports() {
                const search = byId('search').value.trim().toLowerCase();
                const [status, type] = [byId('status').value, byId('type').value];
                const shown = rows.filter((row) => {
                    const show = row.textContent.toLowerCase().includes(search)
                        && (!status || row.dataset.status === status) && (!type || row.dataset.type === type);
                    row.classList.toggle('hidden', !show);
                    return show;
                });
                byId('reports').classList.toggle('hidden', !shown.length);
                byId('noMatches').classList.toggle('hidden', shown.length > 0);
            }
            byId('search').addEventListener('input', filterReports);
            byId('status').addEventListener('change', filterReports);
            byId('type').addEventListener('change', filterReports);

            document.querySelectorAll('[data-description]').forEach((button) => button.addEventListener('click', () => {
                byId('descriptionReport').textContent = `Report #${button.dataset.id}`;
                byId('descriptionText').textContent = button.dataset.description;
                byId('description').showModal();
            }));

            const actions = [...document.querySelectorAll('[data-action]')];
            actions.forEach((button) => button.addEventListener('click', () => {
                const { action, id, url, from } = button.dataset;
                const reportId = replyForm.elements.report_id;
                // A text for one user must not end up in the reply to another
                if (action === 'reply' && reportId.value !== id) {
                    reportId.value = id;
                    byId('message').value = '';
                    showFieldError(byId('message'), '');
                }
                byId(`${action}Report`).textContent = `Report #${id} from ${from}`;
                byId(`${action}Form`).action = url;
                byId(action).showModal();
            }));

            // The last reply was refused: open it again with its text and the reason
            actions.find(({ dataset }) => dataset.action === 'reply' && dataset.id === replyForm.elements.report_id.value)?.click();
        </script>
        <script src="{{ asset('js/sign-in.js') }}"></script>
    @endif
</x-layout>
