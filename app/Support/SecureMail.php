<?php

namespace App\Support;

use RuntimeException;

final class SecureMail
{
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
