<form action="{{ route('knowledge.search') }}" method="get" class="row g-3 position-relative mb-4">
<div class="col-md-7">
<label for="knowledge-query">Search articles, FAQs and categories</label>
<input class="form-control" id="knowledge-query" name="q" maxlength="120" value="{{ request('q') }}" autocomplete="off" data-knowledge-search="{{ route('knowledge.suggestions',absolute:false) }}" aria-controls="knowledge-suggestions">
<ul id="knowledge-suggestions" aria-label="Search suggestions" class="list-group">
</ul>
</div>
<div class="col-md-3">
<label for="knowledge-type">Content type</label>
<select id="knowledge-type" class="form-select" name="type">
<option value="">All types</option>
@foreach(['article'=>'Articles','faq'=>'FAQs','category'=>'Categories'] as $value=>$label)<option value="{{ $value }}" @selected(request('type')===$value)>{{ $label }}</option>
@endforeach</select>
</div>
@if(isset($categories))<div class="col-md-3">
<label for="search-category">Category</label>
<select id="search-category" name="category" class="form-select">
<option value="">All categories</option>
@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category')==$c->id)>{{ $c->name }}</option>
@endforeach</select>
</div>
@endif<div class="col-md-2 align-self-end">
<button class="btn btn-primary">Search</button>
</div>
</form>
<script src="{{ asset('js/knowledge.js') }}" defer>
</script>
