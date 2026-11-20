<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Activity: {{ $member->name }}</x-slot:title>
</x-admin.page-heading>
@include('admin.users.partials.navigation')
<div class="card"><div class="card-body pt-4"><x-admin.table-region label="Records">
<table class="table"><thead><tr><th scope="col">When (UTC)</th><th scope="col">Actor</th><th scope="col">Action</th><th scope="col">Changes</th></tr></thead><tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at }}</td><td>{{ $log->actor_id ?? 'System / guest' }}</td><td>{{ $log->action }}</td><td><pre class="small text-wrap">{{ json_encode(json_decode($log->changes),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre></td></tr>@empty<tr><td colspan="4">No recorded account activity.</td></tr>@endforelse</tbody></table>
</x-admin.table-region>{{ $logs->links('pagination::bootstrap-5') }}</div></div></x-admin-layout>
