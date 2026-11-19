<div class="row g-4">
@forelse($items as $item)<article class="col-md-6 col-lg-4">
<div class="card h-100">
<div class="card-body">
<h3 class="h5">
<a href="{{ route('knowledge.show',$item->slug) }}">{{ $item->title }}</a>
</h3>
<p>{{ $item->excerpt }}</p>
<small>{{ $item->category?->name }} · {{ $item->published_at?->format('j M Y') }}</small>
</div>
</div>
</article>
@empty<p>No published articles yet.</p>
@endforelse</div>
