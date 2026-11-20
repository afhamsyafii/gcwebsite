<?php

namespace App\Services\Website;

use App\Models\Notification;
use App\Models\User;
use App\Security\Rbac;

final class NotificationAdministration
{
    public function read(User $snapshot, string $epoch, ?int $id = null): string
    {
        return Rbac::mutate(function () use ($snapshot, $epoch, $id) {
            $actor = Administration::actor($snapshot, $epoch, 'notifications.view', 'notifications.update');
            $q = Notification::visibleTo($actor);
            if ($id) {
                $note = $q->whereKey($id)->lockForUpdate()->firstOrFail();
                $note->update(['is_read' => true]);
                Rbac::audit('notification.read', 'notification:'.$id, [], $actor->id);

                return NotificationDestination::for($note);
            }
            $count = $q->where('is_read', false)->update(['is_read' => true]);
            Rbac::audit('notifications.read-all', 'notifications', ['count' => $count], $actor->id);

            return route('admin.notifications', absolute: false);
        });
    }
}
