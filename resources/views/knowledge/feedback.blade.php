@unless($preview ?? false)
    @php
        $faq = $record instanceof \App\Models\Faq;
        $scope = $faq ? 'faq_feedback' : 'knowledge_feedback';
        $protected = app(\App\Services\Forms\Recaptcha::class)->widget(\App\Services\Forms\CaptchaScope::from($scope))['required'];
        $reason = old('reason');
    @endphp
    <section class="my-4 border-top pt-3" aria-label="Helpfulness feedback">
        <h2 class="h5">Was this helpful?</h2>
        <p>{{ $record->feedback()->where('helpful', true)->count() }} visitors found this helpful.</p>
        @if(session('knowledge_feedback'))<p role="status">{{ session('knowledge_feedback') }}</p>@endif

        @if($protected)
            <details @if($errors->any()) open @endif>
                <summary class="mb-2">Leave feedback</summary>
        @endif
        <form method="post" action="{{ route($faq ? 'faqs.feedback' : 'knowledge.feedback', $record->slug) }}">
            @csrf
            <label for="feedback-reason">Optional reason (private to our team)</label>
            <textarea class="form-control mb-2" id="feedback-reason" name="reason" maxlength="500" rows="2">{{ is_string($reason) ? $reason : '' }}</textarea>
            <p class="small">Please do not include contact details or other personal information. One response per item per browser session.</p>
            @error('reason')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
            <x-security.recaptcha :scope="$scope" :defer="true" />
            <button class="btn btn-outline-primary" name="helpful" value="1">Helpful</button>
            <button class="btn btn-outline-secondary" name="helpful" value="0">Not helpful</button>
        </form>
        @if($protected)</details>@endif
    </section>
@endunless
