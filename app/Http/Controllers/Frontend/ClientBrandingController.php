<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\Clients\ClientFiles;

final class ClientBrandingController extends Controller
{
    public function __invoke(Client $client, string $asset, ClientFiles $files)
    {
        [$bytes, $type] = $files->branding($client, $asset);

        return response($bytes, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
