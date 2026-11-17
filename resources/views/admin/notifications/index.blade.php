<x-admin-layout>
<main id="main" class="main">
    <h1>Notifications</h1>
    <div class="card"><div class="card-body">
    @foreach($notifications as $note)
        <form method="POST" action="{{ route('notifications.read', $note->id) }}" class="border-bottom py-3">
            @csrf @method('PATCH')
            @can('notifications.update')
            <button type="submit" class="btn btn-link">{{ $note->title }}</button>
            @else
            <h2 class="h5">{{ $note->title }}</h2>
            @endcan
            <p>{{ $note->message }}</p>
        </form>
    @endforeach
    {{ $notifications->links() }}
    </div></div>
</main>
</x-admin-layout>
