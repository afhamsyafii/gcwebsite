<x-page-layout :title="$page->page_name" :links="[['label' => $page->page_name]]"
    :preview-title="$preview ? $page->page_name : null">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/custom-page-content.css') }}">
    </x-slot:head>
    @includeWhen($preview, 'frontend.custom-pages.preview-banner')
    <article class="custom-page-content-outer{{ $page->content_width === 'wide' ? ' custom-page-content-outer--wide' : '' }}">
        <div class="custom-page-rich-text">{!! app(\App\Services\Forms\CmsFormBlocks::class)->render($page->page_content, customPage: true, preview: $preview) !!}</div>
    </article>
</x-page-layout>
