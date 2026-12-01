<x-admin-layout>
    <x-admin.page-heading description="Manage client logos displayed on the Business Services page.">
        <x-slot:title>Clients</x-slot:title>
        @can('clients.download')
            <a class="btn btn-outline-secondary" href="{{ route('clients.history.index') }}">Historical files</a>
        @endcan
        @can('clients.create')
            <a href="{{ route('clients.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add client</a>
        @endcan
    </x-admin.page-heading>
    <x-admin.feedback/>
    <section class="card">
        <div class="card-body">
            @if($clients->isEmpty())
                <x-admin.empty-state icon="people">No clients have been added yet.</x-admin.empty-state>
            @else
                <x-admin.table-region label="Clients">
                    <table class="table datatable align-middle">
                        <thead>
                            <tr><th scope="col">Logo</th><th scope="col">Client name</th><th scope="col">Order</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
                        </thead>
                        <tbody>
                            @foreach($clients as $client)
                                <tr>
                                    <td>@include('admin.clients.file-status', ['client' => $client])</td>
                                    <th scope="row">{{ $client->client_name }}</th>
                                    <td>{{ $client->sort_order }}</td>
                                    <td>
                                        @if($client->file_classification === \App\Models\Client::PUBLIC_BRANDING)
                                            <span class="badge text-bg-success">Published</span>
                                        @else
                                            <span class="badge text-bg-light">Hidden</span>
                                        @endif
                                    </td>
                                    <td>
                                        @canany(['clients.update', 'clients.delete'])
                                            <x-admin.row-actions>
                                                @can('clients.update')
                                                    <li><a href="{{ route('clients.edit', $client) }}" class="dropdown-item"><i class="bi bi-pencil me-2" aria-hidden="true"></i>Edit client</a></li>
                                                @endcan
                                                @if(Gate::allows('clients.delete') && ($client->file_classification !== \App\Models\Client::PUBLIC_BRANDING || Gate::allows('clients.publish')))
                                                    <li>
                                                        <form action="{{ route('clients.destroy', $client) }}" method="POST" onsubmit="return confirm('Delete this client?');">
                                                            @csrf @method('DELETE')
                                                            <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($client) }}">
                                                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2" aria-hidden="true"></i>Delete client</button>
                                                        </form>
                                                    </li>
                                                @endif
                                            </x-admin.row-actions>
                                        @else
                                            <span class="text-body-secondary">—</span>
                                        @endcanany
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-admin.table-region>
            @endif
        </div>
    </section>
</x-admin-layout>
