<x-layout title="Report user - GameStuff">
    <x-report-form title="Report user" :reported-user="$reportedUser" :types="[
        'harassment' => 'Harassment / Abuse',
        'fraud' => 'Fraud / Scamming',
        'spam' => 'Spam / Advertising',
        'impersonation' => 'Impersonation',
        'inappropriate_content' => 'Inappropriate Content',
        'cheating' => 'Cheating / Exploits',
        'threats' => 'Threats / Hate Speech',
    ]">
        <div class="seller">
            <span class="icon-btn avatar" aria-hidden="true">
                {{ Str::upper(Str::substr($reportedUser->username, 0, 1)) }}
                @if ($reportedUser->profile?->profile_picture)
                    <img src="{{ asset('storage/' . $reportedUser->profile->profile_picture) }}" alt="" onerror="this.remove()">
                @endif
            </span>
            <p>You are about to report <strong>{{ Str::limit($reportedUser->username, 60) }}</strong> for breaking our community rules.</p>
        </div>
        <p>Give correct information and evidence. False reports may be penalised.</p>
    </x-report-form>
</x-layout>
