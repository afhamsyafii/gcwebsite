<x-admin-layout>
    <x-admin.page-heading>
        <x-slot:title>{{ $client ? 'Edit Client' : 'Create Client' }}</x-slot:title>
    </x-admin.page-heading>
    <x-admin.feedback/>
    @php($published = $client?->file_classification === \App\Models\Client::PUBLIC_BRANDING)
    @if($published && Gate::denies('clients.publish'))
        <p class="alert alert-info">A user with Client publishing permission can edit this published logo.</p>
    @endif
    <form class="admin-editor-form" method="POST" enctype="multipart/form-data"
        action="{{ $client ? route('clients.update', $client) : route('clients.store') }}">
        @csrf
        @if($client)
            @method('PUT')
            <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($client) }}">
        @endif
        <fieldset @disabled($published && Gate::denies('clients.publish'))>
            <x-admin.form-section title="Client details">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="client_name">Client name <span aria-hidden="true">*</span></label>
                        <input class="form-control" id="client_name" name="client_name" maxlength="255" value="{{ old('client_name', $client?->client_name) }}" required
                            @error('client_name') aria-invalid="true" aria-describedby="client_name-error" @enderror>
                        <x-admin.field-error name="client_name" id="client_name"/>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="website_url">Website URL</label>
                        <input class="form-control" type="url" id="website_url" name="website_url" maxlength="2048" placeholder="https://example.com"
                            value="{{ old('website_url', $client?->website_url) }}" @error('website_url') aria-invalid="true" aria-describedby="website_url-error" @enderror>
                        <x-admin.field-error name="website_url" id="website_url"/>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sort_order">Display order</label>
                        <input class="form-control" type="number" id="sort_order" name="sort_order" min="0" max="2147483647" step="1" value="{{ old('sort_order', $client?->sort_order ?? 0) }}"
                            @error('sort_order') aria-invalid="true" aria-describedby="sort_order-error" @enderror>
                        <x-admin.field-error name="sort_order" id="sort_order"/>
                    </div>
                </div>
            </x-admin.form-section>
            <x-admin.form-section title="Client logo">
                <x-admin.image-input id="file_path" name="file_path" label="Client logo" policy="client"
                    :required="! $client" :current="$client?->hasProcessedLogo() && Gate::allows('clients.view') && app(\App\Services\Clients\ClientFiles::class)->available($client) ? route('clients.logo-preview', $client) : null"/>
                @if($client && ! $client->hasProcessedLogo())
                    <p class="form-text">Upload a new logo to publish this record. Historical files are preserved for reconciliation.</p>
                @endif
                @can('clients.publish')
                    <label class="form-label mt-3" for="publication_status">Publication status</label>
                    <select class="form-select" id="publication_status" name="publication_status"
                        aria-describedby="publication-help @error('publication_status') publication_status-error @enderror"
                        @error('publication_status') aria-invalid="true" @enderror>
                        <option value="hidden" @selected(old('publication_status', $published ? 'published' : 'hidden') === 'hidden')>Hidden</option>
                        <option value="published" @selected(old('publication_status', $published ? 'published' : 'hidden') === 'published')>Published</option>
                    </select>
                    <p class="form-text" id="publication-help">Published logos appear on the Business Services page.</p>
                    <x-admin.field-error name="publication_status" id="publication_status"/>
                @endcan
            </x-admin.form-section>
            <div class="admin-form-actions mt-0">
                <button type="submit" class="btn btn-primary">{{ $client ? 'Save changes' : 'Create Client' }}</button>
            </div>
        </fieldset>
        @can('clients.view')<a href="{{ route('clients.index') }}" class="btn btn-outline-secondary mt-2">Cancel</a>@endcan
    </form>
</x-admin-layout>
