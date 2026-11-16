<x-page-layout :title="$page->page_name"
    :links="[
        
        ['label' => $page->page_name]
    ]">
    <section class="custom-page py-5">
        <div class="container">

            <div class="page-content">
                {!! $page->page_content !!}
            </div>
        </div>
    </section>
</x-page-layout>