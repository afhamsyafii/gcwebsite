<x-admin-layout>
<x-admin.page-heading description="Review recorded administrative and account activity.">
    <x-slot:title>Security Audit</x-slot:title>
</x-admin.page-heading>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<p>Read-only role and permission change history. Authentication secrets are never recorded.</p><div class="card"><div class="card-body table-responsive"><x-admin.table-region label="Security Audit">
<table class="table"><thead><tr><th scope="col">Time (UTC)</th><th scope="col">Actor ID</th><th scope="col">Action</th><th scope="col">Subject</th><th scope="col">Changes</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at }}</td><td>{{ $log->actor_id ?? 'Trusted CLI' }}</td><td>{{ $log->action }}</td><td>{{ $log->subject }}</td><td><pre class="text-wrap">{{ $log->changes }}</pre></td></tr>@empty<tr><td colspan="5">No security changes recorded.</td></tr>@endforelse
</tbody></table>
</x-admin.table-region>{{ $logs->links('pagination::bootstrap-5') }}</div></div>

</x-admin-layout>
