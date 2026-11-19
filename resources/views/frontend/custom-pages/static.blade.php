<x-page-layout :title="$page->page_name"
    :links="[
        
        ['label' => $page->page_name]
    ]"
    :cms-document="$document">

    @section('title', "Bestie | " . $page->page_name?: $page->title)

    @section('meta_description', "Bestie | " .$page->seo_description ?: $page->excerpt)




    @if($document['hasMain'])
        {!! app(\App\Services\Forms\CmsFormBlocks::class)->render($document['body']) !!}
    @else
        <main>
            {!! app(\App\Services\Forms\CmsFormBlocks::class)->render($document['body']) !!}
        </main>
    @endif

</x-page-layout>