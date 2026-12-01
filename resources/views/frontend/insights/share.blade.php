@php
    $sharedUrl = rawurlencode($canonical);
    $shares = [
        'LinkedIn' => ['linkedin', 'https://www.linkedin.com/sharing/share-offsite/?url='.$sharedUrl],
        'Facebook' => ['facebook', 'https://www.facebook.com/sharer/sharer.php?u='.$sharedUrl],
        'WhatsApp' => ['whatsapp', 'https://api.whatsapp.com/send?text='.$sharedUrl],
    ];
@endphp
<div class="insight-share" role="group" aria-label="Share this article">
    @foreach($shares as $network => [$icon, $url])
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="Share on {{ $network }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></a>
    @endforeach
    <details class="insight-copy" data-insight-copy>
        <summary aria-label="Copy article link"><i class="bi bi-link-45deg" aria-hidden="true"></i></summary>
        <div class="insight-copy__panel">
            <label for="insight-url">Article URL</label>
            <input id="insight-url" type="text" readonly value="{{ $canonical }}">
            <button type="button" hidden data-copy-button>Copy link</button>
            <p role="status" data-copy-status>Copy this URL to share the article.</p>
        </div>
    </details>
</div>
