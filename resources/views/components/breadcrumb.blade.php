@props(['title', 'links' => [], 'compact' => false])

<section class="{{ $compact ? 'software-breadcrumb' : 'breadcrumb-header' }} ">
    <div class="container">
        @unless($compact)
            <div class="breadcrumb-overlay"></div>
        @endunless

        <div class="{{ $compact ? 'software-breadcrumb__content' : 'breadcrumb-content container' }}">
            @unless($compact)
                <h1 class="page-title">{{ $title }}</h1>
            @endunless

            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="/">Home</a>

                @foreach($links as $link)
                    <span aria-hidden="true">/</span>

                    @if(isset($link['url']))
                        <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    @else
                        <span class="current" aria-current="page">{{ $link['label'] }}</span>
                    @endif
                @endforeach

            </nav>

        </div>
    </div>
</section>
