<?php

namespace App\Services\Seo;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ContactConversions
{
    private const SESSION_KEY = 'seo.contact_conversion';

    public function issue(Request $request): void
    {
        // A random receipt identifies a successful save without exposing contact data.
        $request->session()->put(self::SESSION_KEY, [
            'receipt' => (string) Str::uuid(),
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);
    }

    public function pending(Request $request): ?string
    {
        if (! $request->hasSession()) {
            return null;
        }
        $pending = $request->session()->get(self::SESSION_KEY);

        return is_array($pending) && ($pending['expires_at'] ?? 0) > now()->timestamp
            ? ($pending['receipt'] ?? null)
            : null;
    }

    public function claim(Request $request, string $receipt): bool
    {
        if ($this->pending($request) !== $receipt) {
            return false;
        }

        // Cache::add is atomic, including when two tabs read the same session receipt.
        $accepted = Cache::add('seo.contact_conversion.'.hash('sha256', $receipt), true, now()->addMinutes(30));
        $request->session()->forget(self::SESSION_KEY);

        return $accepted;
    }
}
