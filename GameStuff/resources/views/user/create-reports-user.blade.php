<x-layout title="Report user - GameStuff">
    <x-report-form title="Report user" :reported-user="$reportedUser" :types="\App\Models\Report::USER_TYPES">
        <div class="seller">
            <x-avatar :user="$reportedUser" class="icon-btn" />
            <p>You are about to report <strong>{{ Str::limit($reportedUser->username, 60) }}</strong> for breaking our community rules.</p>
        </div>
        <p>Give correct information and evidence. False reports may be penalised.</p>
    </x-report-form>
</x-layout>
