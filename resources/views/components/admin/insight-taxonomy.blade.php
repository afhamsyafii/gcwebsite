@props(['records', 'category' => false])

@php
    $title = $category ? 'Insight Categories' : 'Insight Tags';
    $singular = $category ? 'Category' : 'Tag';
    $base = $category ? 'categories' : 'tags';
    $failedForm = old('_taxonomy_form');
    $submittedName = is_string(old('name')) ? old('name') : '';
@endphp

<x-admin-layout>
    <x-admin.page-heading description="Organize Insights and Company News.">
        <x-slot:title>{{ $title }}</x-slot:title>
        @can('insights.create')
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#taxonomy-create">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add {{ $singular }}
            </button>
        @endcan
    </x-admin.page-heading>
    <x-admin.feedback/>
    <section class="card">
        <div class="card-body">
            @if($records->isEmpty())
                <x-admin.empty-state icon="tags">No {{ strtolower($title) }} yet.</x-admin.empty-state>
            @else
                <x-admin.table-region :label="$title">
                    <table class="table align-middle">
                        <thead><tr>
                            <th scope="col">Name</th>
                            @if($category)<th scope="col">Insights</th>@endif
                            <th scope="col">Created</th>
                            <th scope="col">Actions</th>
                        </tr></thead>
                        <tbody>
                            @foreach($records as $record)
                                <tr id="taxonomy-record-{{ $record->id }}">
                                    <th scope="row">{{ $record->name }}</th>
                                    @if($category)<td>{{ $record->insights_count }}</td>@endif
                                    <td>{{ $record->created_at?->format('d M Y') }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                            @can('insights.update')
                                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#taxonomy-{{ $record->id }}">Edit</button>
                                            @endcan
                                            @can('insights.delete')
                                                <form action="{{ route($base.'.destroy', $record) }}" method="POST" onsubmit="return confirm('Delete this item?');">
                                                    @csrf @method('DELETE')
                                                    <input type="hidden" name="_version" value="{{ \App\Services\CmsPublishing::version($record) }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            @endcan
                                            @cannot('insights.update')@cannot('insights.delete')<span class="text-body-secondary">—</span>@endcannot @endcannot
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-admin.table-region>
            @endif
        </div>
    </section>

    @can('insights.create')
        <x-admin.modal-form id="taxonomy-create" :title="'Add '.$singular" :action="route($base.'.store')">
            <input type="hidden" name="_taxonomy_form" value="create">
            <label class="form-label" for="taxonomy-name">{{ $singular }} name</label>
            <input class="form-control" type="text" id="taxonomy-name" name="name" value="{{ $failedForm === 'create' ? $submittedName : '' }}" maxlength="255" required
                @if($failedForm === 'create' && $errors->has('name')) aria-invalid="true" aria-describedby="taxonomy-name-error" @endif>
            @if($failedForm === 'create')<x-admin.field-error name="name" id="taxonomy-name"/>@endif
        </x-admin.modal-form>
    @endcan
    @can('insights.update')
        @foreach($records as $record)
            <x-admin.modal-form :id="'taxonomy-'.$record->id" :title="'Edit '.$singular" :action="route($base.'.update', $record)" method="PUT">
                @php($failed = $failedForm === (string) $record->id)
                <input type="hidden" name="_taxonomy_form" value="{{ $record->id }}">
                <input type="hidden" name="_version" value="{{ $failed && is_string(old('_version')) ? old('_version') : \App\Services\CmsPublishing::version($record) }}">
                <label class="form-label" for="taxonomy-name-{{ $record->id }}">{{ $singular }} name</label>
                <input class="form-control" type="text" id="taxonomy-name-{{ $record->id }}" name="name" value="{{ $failed ? $submittedName : $record->name }}" maxlength="255" required
                    @if($failed && $errors->has('name')) aria-invalid="true" aria-describedby="taxonomy-name-{{ $record->id }}-error" @endif>
                @if($failed)<x-admin.field-error name="name" :id="'taxonomy-name-'.$record->id"/>@endif
            </x-admin.modal-form>
        @endforeach
    @endcan
    @if(is_string($failedForm))
        <span hidden data-taxonomy-reopen="taxonomy-{{ $failedForm }}"></span>
    @endif
</x-admin-layout>
