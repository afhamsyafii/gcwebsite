@php
    $visibleNotifications = \App\Models\Notification::visibleTo($staff);
    $unreadCount = (clone $visibleNotifications)->where('is_read', false)->count();
    $notifications = $visibleNotifications->latest()->limit(5)->get();
@endphp
<div class="dropdown">
    <button type="button" class="admin-icon-button position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
            aria-label="Notifications{{ $unreadCount ? ', '.$unreadCount.' unread' : '' }}">
        <i class="bi bi-bell" aria-hidden="true"></i>
        @if($unreadCount)<span class="admin-notification-count" aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>@endif
    </button>
    <div class="dropdown-menu dropdown-menu-end admin-notification-menu">
        <div class="admin-notification-heading">
            <div><strong>Notifications</strong><div class="small text-body-secondary">{{ $unreadCount }} unread</div></div>
            @if($unreadCount)
                @can('notifications.update')
                    <form method="POST" action="{{ route('admin.notifications.markAllRead') }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Mark all as read</button>
                    </form>
                @endcan
            @endif
        </div>
        <ul class="list-unstyled mb-0">
            @forelse($notifications as $note)
                <li class="admin-notification-item {{ $note->is_read ? '' : 'is-unread' }}">
                    <i class="bi {{ $note->type === 'job' ? 'bi-briefcase' : 'bi-envelope' }}" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <strong>{{ $note->title }}</strong>
                        <p>{{ $note->message }}</p>
                        <time datetime="{{ $note->created_at->toAtomString() }}">{{ $note->created_at->diffForHumans() }}</time>
                    </div>
                    @can('notifications.update')
                        <form method="POST" action="{{ route('notifications.read', $note) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="stretched-link border-0 bg-transparent" aria-label="Read notification: {{ $note->title }}"></button>
                        </form>
                    @else
                        <a class="stretched-link" aria-label="Open notification: {{ $note->title }}" href="{{ \App\Services\Website\NotificationDestination::for($note) }}"></a>
                    @endcan
                </li>
            @empty
                <li class="p-3 text-body-secondary">No notifications yet.</li>
            @endforelse
        </ul>
        <div class="admin-notification-footer"><a href="{{ route('admin.notifications') }}">View all notifications <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
    </div>
</div>
