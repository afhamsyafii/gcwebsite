<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>{{ $career->career_title }}</x-slot:title>
</x-admin.page-heading>
<p>{{ $career->employment_type }} / {{ $career->work_type }} / {{ $career->status }}</p><div class="card"><div class="card-body py-4">{!! $career->career_description !!}</div></div><a class="btn btn-secondary" href="{{ route('careers.index') }}">Back to vacancies</a>@can('careers.update') <a class="btn btn-primary" href="{{ route('careers.edit',$career) }}">Edit vacancy</a>@endcan @can('applications.view') <a class="btn btn-outline-primary" href="{{ route('admin.applications.index',['career_id'=>$career->id]) }}">{{ $career->applications_count }} applications</a>@endcan</x-admin-layout>
