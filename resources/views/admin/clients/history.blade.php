<x-admin-layout>
    <x-admin.page-heading description="Review preserved pre-logo files. Use the operator migration for pending files.">
        <x-slot:title>Historical Client files</x-slot:title>
        <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary">Back to Clients</a>
    </x-admin.page-heading>
    @foreach(['Attached legacy files' => $current, 'Files retained after replacement or deletion' => $archive] as $title => $rows)
        <x-admin.form-section :title="$title">
            @forelse($rows as $record)
                <div class="d-flex flex-wrap align-items-center gap-2 py-2 border-bottom">
                    <span>Client #{{ $record->client_id ?? $record->id }}{{ $record->client_id ? ' · File #'.$record->id : '' }}</span>
                    @if($record->file_classification === null)
                        <span class="text-body-secondary">Pending private migration</span>
                    @elseif(! app(\App\Services\Clients\ClientFiles::class)->available($record))
                        <span class="text-body-secondary">File unavailable</span>
                    @else
                        <a href="{{ route($record->client_id ? 'clients.history.download' : 'clients.document', $record) }}">
                            Download historical file<span class="visually-hidden"> for Client #{{ $record->client_id ?? $record->id }}</span>
                        </a>
                    @endif
                </div>
            @empty
                <p class="text-body-secondary mb-0">No historical files.</p>
            @endforelse
            {{ $rows->withQueryString()->links() }}
        </x-admin.form-section>
    @endforeach
</x-admin-layout>
