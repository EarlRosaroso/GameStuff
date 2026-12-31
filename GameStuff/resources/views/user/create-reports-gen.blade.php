<x-layout title="Submit a report - GameStuff">
    <x-report-form title="Submit a report" :types="\App\Models\Report::GENERAL_TYPES">
        <p>Help us improve by reporting the problems you find.</p>
    </x-report-form>

    @isset($reports)
        <div class="listing-header">
            <h2>Your reports</h2>
        </div>
        @if ($reports->isEmpty())
            <div class="empty-state">
                <h3>{{ $reports->total() ? 'This page does not exist' : 'No reports' }}</h3>
                <p>{{ $reports->total() ? 'There are fewer pages of reports.' : 'You have not sent any reports yet.' }}</p>
            </div>
        @else
            <ul class="news">
                @foreach ($reports as $report)
                    <li class="news-item">
                        <div>
                            <strong>{{ \App\Models\Report::typeLabel($report->type) }}</strong>
                            <span class="tag">{{ $report->status ? 'Closed' : 'Open' }}</span>
                            @if ($report->reportedUser)
                                <p>Reported user: {{ $report->reportedUser->username }}</p>
                            @endif
                            <p>{{ Str::limit($report->description, 150) }}</p>
                            <p class="muted">#{{ $report->id }} · {{ $report->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <x-page-links :pages="$reports" />
    @endisset
</x-layout>
