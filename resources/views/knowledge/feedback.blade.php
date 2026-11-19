@unless($preview ?? false)<section class="my-4 border-top pt-3" aria-label="Helpfulness feedback">
<h2 class="h5">Was this helpful?</h2>
<p>{{ $record->feedback()->where('helpful',true)->count() }} visitors found this helpful.</p>
@if(session('knowledge_feedback'))<p role="status">{{ session('knowledge_feedback') }}</p>
@endif<form method="post" action="{{ route($record instanceof \App\Models\Faq?'faqs.feedback':'knowledge.feedback',$record->slug) }}">
@csrf<label for="feedback-reason">Optional reason (private to our team)</label>
<textarea class="form-control mb-2" id="feedback-reason" name="reason" maxlength="500" rows="2">
</textarea>
<p class="small">Please do not include contact details or other personal information. One response per item per browser session.</p>
<button class="btn btn-outline-primary" name="helpful" value="1">Helpful</button> <button class="btn btn-outline-secondary" name="helpful" value="0">Not helpful</button>
</form>
</section>
@endunless
