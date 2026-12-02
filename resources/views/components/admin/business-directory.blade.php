@props(['title', 'description', 'module', 'singular', 'records', 'nameField', 'designation' => false])

<x-admin-layout>
    <x-admin.page-heading :description="$description">
        <x-slot:title>{{ $title }}</x-slot:title>
        @can($module.'.create')
            <a href="{{ route($module.'.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add {{ $singular }}</a>
        @endcan
    </x-admin.page-heading>

    <x-admin.feedback/>
    <section class="card">
        <div class="card-body">
            @if($records->isEmpty())
                <x-admin.empty-state icon="people">No {{ strtolower($title) }} have been added yet.</x-admin.empty-state>
            @else
                <x-admin.table-region :label="$title">
                    <table class="table datatable align-middle">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Name</th>
                                @if($designation)<th scope="col">Designation</th>@endif
                                @if($module === 'employees')<th scope="col">Public profile</th>@endif
                                <th scope="col">Image</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $record)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <th scope="row">{{ $record->$nameField }}</th>
                                    @if($designation)<td>{{ $record->employee_designation }}</td>@endif
                                    @if($module === 'employees')<td>{{ $record->is_public ? 'Visible' : 'Hidden' }}</td>@endif
                                    <td>
                                        @php($image = in_array($module, ['partners', 'institutions'], true) ? \App\Services\Website\OrganisationLogoFiles::url($record->file_path) : \App\Support\PublicImages::availableUrl($record->file_path))
                                        @if($image)
                                            <img class="admin-table-image" src="{{ $image }}" width="72" height="44" alt="" loading="lazy">
                                        @else
                                            <span class="text-body-secondary">No image</span>
                                        @endif
                                    </td>
                                    <td>
                                        @canany([$module.'.update', $module.'.delete'])
                                            <x-admin.row-actions>
                                                @can($module.'.update')
                                                    <li><a href="{{ route($module.'.edit', $record) }}" class="dropdown-item"><i class="bi bi-pencil me-2" aria-hidden="true"></i>Edit {{ $singular }}</a></li>
                                                @endcan
                                                @can($module.'.delete')
                                                    <li>
                                                        <form action="{{ route($module.'.destroy', $record) }}" method="POST" onsubmit="return confirm('Delete this record?');">
                                                            @csrf @method('DELETE')
                                                            @if(in_array($module, ['employees', 'partners', 'institutions'], true))
                                                                <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($record) }}">
                                                            @endif
                                                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2" aria-hidden="true"></i>Delete {{ $singular }}</button>
                                                        </form>
                                                    </li>
                                                @endcan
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
