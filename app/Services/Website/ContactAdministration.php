<?php

namespace App\Services\Website;

use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\Notification;
use App\Models\User;
use App\Security\Rbac;

final class ContactAdministration
{
    public function delete(User $snapshot, string $epoch, int $id): void
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $id) {
            $actor = Administration::actor($snapshot, $epoch, 'contacts.delete');
            $contact = Contact::whereKey($id)->lockForUpdate()->firstOrFail();
            ContactReceipt::where('contact_id', $id)->update(['mail_status' => 'cancelled']);
            Notification::whereIn('type', ['contact', 'quote'])->whereIn('link', NotificationDestination::links('contacts', $id))->delete();
            $contact->delete();
            Rbac::audit('contact.deleted', 'contact:'.$id, [], $actor->id);
        });
    }
}
