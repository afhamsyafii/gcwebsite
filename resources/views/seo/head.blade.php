@php
    $seo = app(\App\Services\Seo\SeoManager::class);
    $settings = $seo->settings();
    $meta = $seo->resolve(app(\App\Services\Seo\ContentCatalog::class)->current());
@endphp
<title>{{ $meta['title'] }}</title>
<meta name="description" content="{{ $meta['description'] }}">
<meta name="robots" content="{{ $meta['robots'] }}">
@if($meta['canonical'])<link rel="canonical" href="{{ $meta['canonical'] }}">@endif
<meta property="og:site_name" content="{{ $settings['site_name'] }}">
<meta property="og:type" content="{{ $meta['type'] }}">
<meta property="og:title" content="{{ $meta['og_title'] }}">
<meta property="og:description" content="{{ $meta['og_description'] }}">
@if($meta['canonical'])<meta property="og:url" content="{{ $meta['canonical'] }}">@endif
<meta name="twitter:card" content="{{ $meta['image'] ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $meta['og_title'] }}">
<meta name="twitter:description" content="{{ $meta['og_description'] }}">
@if($meta['image'])
<meta property="og:image" content="{{ $meta['image'] }}">
<meta name="twitter:image" content="{{ $meta['image'] }}">
@if($meta['image_width'])<meta property="og:image:width" content="{{ $meta['image_width'] }}"><meta property="og:image:height" content="{{ $meta['image_height'] }}">@endif
@endif
@if($settings['google_verification'])<meta name="google-site-verification" content="{{ $settings['google_verification'] }}">@endif
@if($settings['bing_verification'])<meta name="msvalidate.01" content="{{ $settings['bing_verification'] }}">@endif
@if($meta['schema'])<script type="application/ld+json">{!! json_encode($meta['schema'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) !!}</script>@endif
