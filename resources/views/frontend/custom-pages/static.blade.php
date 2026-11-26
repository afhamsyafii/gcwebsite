<x-front-layout document-layout :preview-title="$preview ? $page->page_name : null">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/custom-page-frame.css') }}">
        <script src="{{ asset('js/custom-page-frame.js') }}" defer></script>
    </x-slot:head>
    @includeWhen($preview, 'frontend.custom-pages.preview-banner')
    <iframe class="custom-page-document" data-custom-page-frame src="{{ $documentUrl }}"
        title="{{ $page->page_name }}" sandbox="allow-scripts" referrerpolicy="no-referrer"></iframe>
</x-front-layout>
