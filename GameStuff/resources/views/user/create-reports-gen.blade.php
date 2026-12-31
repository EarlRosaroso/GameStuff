<x-layout title="Submit a report - GameStuff">
    <x-report-form title="Submit a report" :types="[
        'bugs' => 'Bugs',
        'listing_problem' => 'Listing Problem',
        'purchase' => 'Purchase',
        'other' => 'Other',
    ]">
        <p>Help us improve by reporting the problems you find.</p>
    </x-report-form>
</x-layout>
