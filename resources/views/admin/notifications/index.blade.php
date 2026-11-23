<x-admin-layout>
    <x-admin.page-heading description="Review the website activity notifications available to you.">
        <x-slot:title>Notifications</x-slot:title>
        @can('notifications.update')
            <form method="POST" action="{{ route('admin.notifications.markAllRead') }}">
                @csrf @method('PATCH')
                <button class="btn btn-outline-primary" type="submit">Mark visible notifications as read</button>
            </form>
        @endcan
    </x-admin.page-heading>
    <x-admin.feedback/>

    <section class="card">
        <div class="card-body">
            <ul class="list-unstyled mb-0">
                @forelse($notifications as $note)
                    <li class="admin-inbox-row py-3 border-bottom">
                        <span class="admin-stat-icon" aria-hidden="true"><i class="bi {{ $note->type === 'job' ? 'bi-briefcase' : 'bi-envelope' }}"></i></span>
                        <div class="min-w-0">
                            @can('notifications.update')
                                <form method="POST" action="{{ route('notifications.read', $note) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-link fw-semibold p-0">{{ $note->title }}</button>
                                </form>
                            @else
                                <a class="fw-semibold" href="{{ \App\Services\Website\NotificationDestination::for($note) }}">{{ $note->title }}</a>
                            @endcan
                            <p class="mb-1">{{ $note->message }}</p>
                            <time class="small text-body-secondary" datetime="{{ $note->created_at->toAtomString() }}">{{ $note->created_at->format('j M Y H:i') }}</time>
                        </div>
                        <x-admin.status :value="$note->is_read ? 'Read' : 'Unread'"/>
                    </li>
                @empty
                    <li><x-admin.empty-state icon="bell">No notifications available.</x-admin.empty-state></li>
                @endforelse
            </ul>
            <div class="mt-3">{{ $notifications->links('pagination::bootstrap-5') }}</div>
        </div>
    </section>
</x-admin-layout>
