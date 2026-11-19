<x-page-layout :title="$page->page_name" :links="[['label' => $page->page_name]]">
    <section class="container-fluid py-3">
        <iframe src="{{ $documentUrl }}" title="{{ $page->page_name }}" sandbox="allow-scripts" referrerpolicy="no-referrer" style="width:100%;height:80vh;border:0"></iframe>
    </section>
</x-page-layout>
