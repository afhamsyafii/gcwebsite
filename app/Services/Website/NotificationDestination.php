<?php

namespace App\Services\Website;

use App\Models\CareerApplication;
use App\Models\Contact;
use App\Models\Notification;

final class NotificationDestination
{
    public static function links(string $module, int $id): array
    {
        $path = '/admin/'.$module.'/'.$id;

        return array_unique([$path, rtrim(config('app.url'), '/').$path, 'https://goldcheers.com.my'.$path, 'http://goldcheers.com.my'.$path]);
    }

    public static function for(Notification $note): string
    {
        $raw = $note->getRawOriginal('link');
        $module = match ($note->type) {
            'contact','quote' => 'contacts', 'job' => 'applications', default => null
        };
        $path = is_string($raw) ? parse_url($raw, PHP_URL_PATH) : null;
        if ($module && is_string($path) && preg_match('~^/admin/'.$module.'/([1-9][0-9]*)$~D', $path, $m) && in_array($raw, self::links($module, (int) $m[1]), true)) {
            $exists = $module === 'contacts' ? Contact::whereKey($m[1])->exists() : CareerApplication::whereKey($m[1])->exists();
            if ($exists) {
                return $path;
            }
        }

        return route('admin.notifications', absolute: false);
    }
}
