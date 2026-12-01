<x-admin-layout>
    <x-admin.page-heading>
        <x-slot:title>{{ $client ? 'Edit Client' : 'Create Client' }}</x-slot:title>
    </x-admin.page-heading>
    <x-admin.feedback/>

    <form class="admin-editor-form" method="POST" enctype="multipart/form-data"
        action="{{ $client ? route('clients.update', $client) : route('clients.store') }}">
        @csrf
        @if($client)
            @method('PUT')
            <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($client) }}">
        @endif
        <x-admin.form-section title="Client details">
            <label class="form-label" for="client_name">Client name <span aria-hidden="true">*</span></label>
            <input class="form-control" id="client_name" name="client_name" maxlength="255" value="{{ old('client_name', $client?->client_name) }}" required
                @error('client_name') aria-invalid="true" aria-describedby="client_name-error" @enderror>
            <x-admin.field-error name="client_name" id="client_name"/>
        </x-admin.form-section>

        <x-admin.form-section title="Client file">
            @if($client)
                <div class="mb-3">@include('admin.clients.file-status', ['client' => $client])</div>
            @endif
            <label class="form-label" for="file_path">{{ $client ? 'Replace file' : 'Upload file' }}</label>
            <input type="file" class="form-control" id="file_path" name="file_path"
                accept=".jpg,.jpeg,.png,.pdf,.docx" @required(! $client) aria-describedby="client-file-help @error('file_path') file_path-error @enderror"
                @error('file_path') aria-invalid="true" @enderror>
            <p class="form-text" id="client-file-help">JPG, PNG, PDF or non-macro DOCX, up to 4 MB. Uploads are private by default.</p>
            <x-admin.field-error name="file_path" id="file_path"/>
            @can('clients.publish')
                <div class="form-check mt-3">
                    <input type="checkbox" id="publish_branding" name="publish_branding" value="1" class="form-check-input"
                        aria-describedby="client-branding-help" @checked(old('publish_branding'))>
                    <label for="publish_branding" class="form-check-label">Approve the new image for public use</label>
                    <p class="form-text" id="client-branding-help">Choose a new JPG or PNG. Approved images can be viewed by anyone with the link.</p>
                </div>
                <x-admin.field-error name="publish_branding" id="publish_branding"/>
            @endcan
        </x-admin.form-section>
        <div class="admin-form-actions mt-0">
            <button type="submit" class="btn btn-primary">{{ $client ? 'Save changes' : 'Create Client' }}</button>
            @can('clients.view')<a href="{{ route('clients.index') }}" class="btn btn-outline-secondary">Cancel</a>@endcan
        </div>
    </form>
</x-admin-layout>
