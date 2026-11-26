<?php

namespace App\Services;

use App\Models\Page;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;

final class CustomPagePreview
{
    public function documentUrl(Page $page, User $actor, string $sessionId): string
    {
        $payload = json_encode([
            'custom-page-preview',
            $page->id,
            $actor->id,
            (string) $actor->auth_version,
            $sessionId,
            CmsPublishing::version($page),
            now()->addMinutes(5)->timestamp,
        ], JSON_THROW_ON_ERROR);
        $grant = rtrim(strtr(Crypt::encryptString($payload), '+/', '-_'), '=');

        return route('custom.pages.preview-asset', [
            'pageId' => $page->id,
            'scope' => $this->scope($grant),
            'grant' => $grant,
            'assetPath' => 'index.html',
        ]);
    }

    private function scope(string $grant): string
    {
        // Keep the CSP source short while binding its directory to one encrypted grant.
        return substr(hash('sha256', $grant), 0, 32);
    }

    public function resolve(int $pageId, string $scope, string $grant): Page
    {
        abort_unless(hash_equals($this->scope($grant), $scope), 404);

        try {
            $payload = json_decode(
                Crypt::decryptString(strtr($grant, '-_', '+/')), true, flags: JSON_THROW_ON_ERROR
            );
        } catch (DecryptException | \JsonException) {
            abort(404);
        }

        abort_unless(is_array($payload) && array_is_list($payload) && count($payload) === 7 && $payload[0] === 'custom-page-preview' && $payload[1] === $pageId, 404);
        [, , $userId, $authVersion, $sessionId, $version, $expires] = $payload;
        abort_if($expires <= now()->timestamp, 404);
        // The opaque document does not need a session cookie. For server-side
        // sessions, destroying the issuing session also revokes its grants.
        if (config('session.driver') !== 'cookie') {
            $session = session()->driver()->getHandler()->read($sessionId);
            abort_unless(is_string($session) && $session !== '', 404);
        }
        $actor = User::find($userId);
        abort_unless($actor && $actor->is_active && hash_equals((string) $actor->auth_version, $authVersion), 404);
        abort_unless(Gate::forUser($actor)->allows(['admin', 'pages.view']), 404);

        $page = Page::findOrFail($pageId);
        abort_unless(hash_equals(CmsPublishing::version($page), $version), 404);

        return $page;
    }
}
