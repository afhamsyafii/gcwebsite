<x-page-layout :title="$page->page_name" :links="[['label' => $page->page_name]]">
    <div class="py-5"><div class="container">{!! app(\App\Services\Forms\CmsFormBlocks::class)->render($page->page_content) !!}</div></div>
</x-page-layout>
