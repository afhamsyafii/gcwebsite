<x-front-layout>
    <x-slot:head>@vite('resources/css/contact-centre.css')</x-slot:head>
    <div class="contact-public">
        <x-breadcrumb compact title="Contact Us" :links="[['label' => 'Contact Us']]" />
        <div class="container contact-confirmation" id="contact">
            <div role="status">
                <i class="bi bi-check-circle" aria-hidden="true"></i>
                <h1>Thank you for reaching out.</h1>
                <p>Your enquiry has been received and is available for our team to review.</p>
            </div>
            <div class="contact-confirmation__actions">
                <a class="contact-button" href="{{ url('/') }}">Back to homepage</a>
                <a class="contact-button contact-button--outline" href="{{ url('/software-solutions') }}">Explore our solutions</a>
            </div>
        </div>
    </div>
</x-front-layout>
