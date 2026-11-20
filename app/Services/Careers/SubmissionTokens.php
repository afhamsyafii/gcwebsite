<?php

namespace App\Services\Careers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubmissionTokens
{
    public function issue(Request $r, int $career): string
    {
        $tokens = $r->session()->get('careers.tokens', []);
        $tokens = is_array($tokens) ? $tokens : [];
        $tokens = array_filter($tokens, fn ($v) => is_array($v) && ($v['time'] ?? 0) > now()->subHour()->timestamp);
        if (! isset($tokens[$career])) {
            $tokens[$career] = ['token' => Str::random(64), 'time' => now()->timestamp];
        }
        $r->session()->put('careers.tokens', array_slice($tokens, -10, null, true));

        return $tokens[$career]['token'];
    }

    public function key(Request $r, int $career, string $token): string
    {
        $known = $r->session()->get('careers.tokens', [])[$career] ?? null;
        if (! is_array($known) || ! is_string($known['token'] ?? null) || ! hash_equals($known['token'], $token) || ($known['time'] ?? 0) <= now()->subHour()->timestamp) {
            throw ValidationException::withMessages(['submission_token' => 'The form expired. Reload it before submitting.']);
        }

        return hash_hmac('sha256', $career.':'.$token, config('app.key'));
    }
}
