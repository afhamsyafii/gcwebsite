<x-page-layout :title="$page->page_name"
    :links="[
        
        ['label' => $page->page_name]
    ]">

    @section('title', "Bestie | " .$page->page_name?: $page->title)

    @section('meta_description', "Bestie | " .$page->seo_description ?: $page->excerpt)




    <main>
        <div class="max-w-none">
            {!! app(\App\Services\Forms\CmsFormBlocks::class)->render($page->page_content ?? '') !!}
        </div>
    </main>

</x-page-layout>