<?php

namespace App\Support;

use Illuminate\Routing\UrlGenerator;
use RuntimeException;

final class SecureMail
{
    public static function urls(): UrlGenerator
    {
        $root = rtrim((string) config('app.url'), '/');
        $parts = parse_url($root);
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || (app()->environment('production') && $parts['scheme'] !== 'https')) {
            throw new RuntimeException('Configure an approved HTTPS application URL for security mail.');
        }
        // Never derive a credential-bearing mail origin from an HTTP Host header.
        $urls = clone app('url');
        // Detach any cached route generator that still references the original.
        $urls->setRequest($urls->getRequest());
        $urls->forceRootUrl($root);
        $urls->forceScheme($parts['scheme']);

        return $urls;
    }

    // A log transport would persist credential-bearing links in plaintext.
    public static function check(?string $name = null, array $seen = []): void
    {
        $name ??= config('mail.default');
        if (in_array($name, $seen, true)) {
            throw new RuntimeException('Mail transport cycle.');
        }
        $mailer = config('mail.mailers.'.$name, []);
        if (($mailer['transport'] ?? null) === 'log') {
            throw new RuntimeException('Staff security mail requires a non-logging transport.');
        }
        foreach ($mailer['mailers'] ?? [] as $child) {
            self::check($child, [...$seen, $name]);
        }
    }
}
