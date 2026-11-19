<x-page-layout :title="$page->page_name" :links="[['label' => $page->page_name]]">
    <main class="py-5"><div class="container">{!! $page->page_content !!}</div></main>
</x-page-layout>
