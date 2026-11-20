<?php

namespace App\Services\Website;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SubmissionTokens
{
    public function issue(Request $r, string $scope): string
    {
        return Crypt::encryptString(json_encode(['scope' => $scope, 'session' => hash('sha256', $r->session()->token()), 'nonce' => (string) Str::uuid(), 'issued' => now()->timestamp], JSON_THROW_ON_ERROR));
    }

    public function key(Request $r, string $scope): string
    {
        try {
            $raw = $r->input('submission_token');
            if (! is_string($raw) || strlen($raw) > 2048) {
                throw new \RuntimeException;
            }
            $token = json_decode(Crypt::decryptString($raw), true, 8, JSON_THROW_ON_ERROR);
            if (($token['scope'] ?? null) !== $scope || ! is_string($token['session'] ?? null) || ! hash_equals(hash('sha256', $r->session()->token()), $token['session']) || ! Str::isUuid($token['nonce'] ?? '') || ! is_int($token['issued'] ?? null) || $token['issued'] <= now()->subHour()->timestamp || $token['issued'] > now()->addSeconds(10)->timestamp) {
                throw new \RuntimeException;
            }
        } catch (\Throwable) {
            throw ValidationException::withMessages(['submission_token' => 'This form expired. Reload it before submitting.']);
        }

        return hash_hmac('sha256', $scope.':'.$token['nonce'], config('app.key'));
    }
}
