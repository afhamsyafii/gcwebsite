@if($client->hasProcessedLogo() && app(\App\Services\Clients\ClientFiles::class)->available($client))
    @can('clients.view')
        <img class="admin-table-image object-fit-contain" src="{{ route('clients.logo-preview', $client) }}"
            width="72" height="44" alt="" loading="lazy">
    @endcan
@elseif($client->hasProcessedLogo())
    <span class="text-body-secondary">Logo unavailable</span>
@else
    <span class="text-body-secondary">Awaiting logo</span>
@endif
