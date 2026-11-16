<section class="breadcrumb-header">
    <div class="breadcrumb-overlay"></div>

    <div class="breadcrumb-content container">

        <h1 class="page-title">{{ $title }}</h1>

        <div class="breadcrumb">
            <a href="/">Home</a>

            @foreach($links as $link)
                <span>/</span>

                @if(isset($link['url']))
                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @else
                    <span class="current">{{ $link['label'] }}</span>
                @endif
            @endforeach

        </div>

    </div>
</section>