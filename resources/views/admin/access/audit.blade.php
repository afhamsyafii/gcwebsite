<x-admin-layout>
<main id="main" class="main">
<h1>Security Audit</h1>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<p>Read-only role and permission change history. Authentication secrets are never recorded.</p><div class="card"><div class="card-body table-responsive"><table class="table"><thead><tr><th>Time (UTC)</th><th>Actor ID</th><th>Action</th><th>Subject</th><th>Changes</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at }}</td><td>{{ $log->actor_id ?? 'Trusted CLI' }}</td><td>{{ $log->action }}</td><td>{{ $log->subject }}</td><td><pre class="text-wrap">{{ $log->changes }}</pre></td></tr>@empty<tr><td colspan="5">No security changes recorded.</td></tr>@endforelse
</tbody></table>{{ $logs->links() }}</div></div>
</main>
</x-admin-layout>
