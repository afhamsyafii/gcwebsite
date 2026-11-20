<x-admin-layout>
<main id="main" class="main">
    <h1>Notifications</h1>
    <div class="card"><div class="card-body">
    @if(session('success'))<div role="status" class="alert alert-success">{{ session('success') }}</div>@endif
    @can('notifications.update')<form method="POST" action="{{ route('admin.notifications.markAllRead') }}">@csrf @method('PATCH')<button class="btn btn-primary" type="submit">Mark visible notifications as read</button></form>@endcan
    @forelse($notifications as $note)
        <form method="POST" action="{{ route('notifications.read', $note->id) }}" class="border-bottom py-3">
            @csrf @method('PATCH')
            @can('notifications.update')
            <button type="submit" class="btn btn-link">{{ $note->title }}</button>
            @else
            <a href="{{ \App\Services\Website\NotificationDestination::for($note) }}">{{ $note->title }}</a>
            @endcan
            <p>{{ $note->message }}</p>
        </form>
    @empty<p>No notifications available.</p>
    @endforelse
    {{ $notifications->links() }}
    </div></div>
</main>
</x-admin-layout>
