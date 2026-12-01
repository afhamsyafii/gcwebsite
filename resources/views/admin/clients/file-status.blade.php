@php($available = app(\App\Services\Clients\ClientFiles::class)->available($client))
@if($client->file_classification === null)
    <span class="text-body-secondary">Legacy file pending private migration</span>
@elseif(! $available)
    <span class="text-body-secondary">File unavailable</span>
@elseif($client->file_classification === \App\Models\Client::PUBLIC_BRANDING)
    <img class="admin-table-image" src="{{ route('clients.branding', [$client, $client->file_path]) }}"
        width="72" height="44" alt="" loading="lazy">
    <span class="ms-1">Approved public branding</span>
@else
    <span>Private file · {{ strtoupper(pathinfo($client->file_path, PATHINFO_EXTENSION)) }}</span>
    @can('clients.download')
        @can('clients.view')
            <a class="ms-2" href="{{ route('clients.document', $client) }}">Download private file<span class="visually-hidden"> for {{ $client->client_name }}</span></a>
        @endcan
    @endcan
@endif
