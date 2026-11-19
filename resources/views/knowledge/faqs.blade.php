<x-page-layout>
<section class="container py-5 knowledge-center">
<h1>Frequently Asked Questions</h1>
@include('knowledge.nav')<form method="get" class="row g-3 mb-4">
<div class="col-md-4">
<label for="q">Search FAQs</label>
<input class="form-control" name="q" id="q" maxlength="120" value="{{ request('q') }}">
</div>
<div class="col-md-3">
<label for="category">Category</label>
<select class="form-select" id="category" name="category">
<option value="">All categories</option>
@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category')==$category->id)>{{ $category->name }}</option>
@endforeach</select>
</div>
<div class="col-md-3">
<label for="service">Business service</label>
<select class="form-select" name="service" id="service">
<option value="">All services</option>
@foreach($services as $service)<option value="{{ $service->id }}" @selected(request('service')==$service->id)>{{ $service->service_title }}</option>
@endforeach</select>
</div>
<div class="col-md-2 align-self-end">
<button class="btn btn-primary">Filter FAQs</button>
</div>
</form>
@if($faqs->isEmpty())<p>No published FAQs match your search.</p>
@endif @include('knowledge.faq-section'){{ $faqs->links() }}</section>
</x-page-layout>
