<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Page SEO: {{ $content['title'] ?? 'Homepage' }}</x-slot:title>
</x-admin.page-heading>
    <p>Public URL: <a href="{{ $content['path'] }}" target="_blank" rel="noopener">{{ $content['path'] }}</a></p>
    @include('admin.seo.feedback')
    <div class="card"><div class="card-body pt-4">
    <form method="post" action="{{ route('seo.update', $content['reference']) }}">@csrf @method('PUT')
        <input type="hidden" name="_version" value="{{ old('_version', $version) }}">
        @foreach(['title'=>'Meta title','description'=>'Meta description','canonical'=>'Canonical URL','og_title'=>'Open Graph title','og_description'=>'Open Graph description','image'=>'Social sharing image'] as $field=>$label)
        <div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label>
            @if(in_array($field,['description','og_description']))<textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="500">{{ old($field, $values[$field] ?? '') }}</textarea>
            @else<input class="form-control" id="{{ $field }}" name="{{ $field }}" @if($field === 'image') aria-describedby="social-image-help" @endif value="{{ old($field, $values[$field] ?? '') }}" maxlength="{{ in_array($field,['canonical','image']) ? 2048 : 200 }}">@endif
        @if($field === 'image')<p class="form-text" id="social-image-help">Enter the URL of an existing public image. Recommended 1200 × 630 px (1.91:1).</p>@endif
        </div>
        @endforeach
        <p class="form-text">Leave overrides blank to use defaults. Canonicals must use https://goldcheers.com.my. Social images must be existing public raster images on that domain.</p>
        @foreach(['indexable'=>'Allow indexing','follow'=>'Allow following links','sitemap'=>'Include in sitemap when canonical'] as $field=>$label)
        <input type="hidden" name="{{ $field }}" value="0"><div class="form-check mb-3"><input class="form-check-input" id="{{ $field }}" name="{{ $field }}" type="checkbox" value="1" @checked(old($field, $values[$field] ?? true))><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div>
        @endforeach
        <div class="mb-3"><label class="form-label" for="schema_type">Structured data type</label><select class="form-select" id="schema_type" name="schema_type"><option value="">Automatic for this page</option>@foreach($types as $type)<option value="{{ $type }}" @selected(old('schema_type', $values['schema_type'] ?? '')===$type)>{{ $type }}</option>@endforeach</select></div>
        @if($content['type']==='service')<div class="mb-3"><label class="form-label" for="service_type">Service type (optional)</label><input class="form-control" id="service_type" name="service_type" value="{{ old('service_type', $values['service_type'] ?? '') }}" maxlength="200"></div>@endif
        <button class="btn btn-primary">Save page SEO</button> <a class="btn btn-secondary" href="{{ route('seo.index') }}">Back to SEO Management</a>
    </form>
    </div></div>

</x-admin-layout>
