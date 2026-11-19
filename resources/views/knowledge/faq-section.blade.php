@if($faqs->isNotEmpty())<section class="my-4" aria-label="Frequently asked questions">
@foreach($faqs as $entry)<details class="mb-3 border rounded p-3">
<summary>{{ $entry->question }}</summary>
<div class="knowledge-rich mt-3">{!! $entry->answer !!}</div>
<a href="{{ route('faqs.show',$entry->slug) }}">View FAQ</a>
</details>
@endforeach</section>
@endif
