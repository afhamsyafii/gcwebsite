<div class="container py-3">
    <details id="analytics-preferences" @if(! \App\Services\Analytics\Preference::decided(request())) open @endif>
        <summary class="fw-semibold">Analytics preferences</summary>
        <p class="mt-2 mb-2">Allow optional first-party analytics to help us understand how this website is used. Your choice does not affect access to the site.</p>
        <form method="post" action="{{ route('analytics.preference', absolute: false) }}" class="d-flex gap-2 flex-wrap">
            @csrf
            <input type="hidden" name="return" value="{{ request()->attributes->get(\App\Services\Analytics\PublicPage::ATTRIBUTE) }}">
            @if(\App\Services\Analytics\Preference::browser(request()) === null)
                <button class="btn btn-sm btn-outline-light" name="choice" value="allow">Allow analytics</button>
            @endif
            <button class="btn btn-sm btn-outline-light" name="choice" value="decline">
                {{ \App\Services\Analytics\Preference::browser(request()) !== null ? 'Withdraw analytics consent' : 'Decline analytics' }}
            </button>
        </form>
    </details>
</div>
