@php($opportunities = route('frontend.careers.index', ['page' => 1]))
<x-front-layout>
    <x-slot:head>@vite('resources/css/recruitment.css')</x-slot:head>
    <div class="careers-public recruitment">
        <x-breadcrumb compact title="Application received" :links="[['url' => $opportunities, 'label' => 'Careers'], ['label' => 'Application received']]" />
        <div class="container career-confirmation">
            <div role="status">
                <i class="bi bi-check-circle" aria-hidden="true"></i>
                <h1>Application received.</h1>
                <p>Thank you for your interest in joining Gold-Cheers. Your job application was submitted successfully.</p>
                <div class="career-reference">
                    <span>Your application reference</span>
                    <strong>{{ $reference }}</strong>
                </div>
                <p>Please keep this reference for your records.</p>
            </div>
            <a class="career-button" href="{{ $opportunities }}#open-positions">Explore other opportunities</a>
        </div>
    </div>
</x-front-layout>
