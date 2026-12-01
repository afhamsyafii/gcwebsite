<?php

namespace App\Services\Clients;

use App\Models\Client;
use App\Models\ClientHistoricalFile;
use App\Security\Rbac;
use RuntimeException;

final class LegacyFiles
{
    public function __construct(private ClientFiles $files, private FileStorage $storage) {}

    public function move(Client|ClientHistoricalFile $snapshot, bool $apply): string
    {
        if ($snapshot->file_classification !== null) {
            return 'already-classified';
        }
        try {
            [$bytes, $extension] = $this->storage->legacy($snapshot->file_path);
        } catch (RuntimeException $e) {
            return match ($e->getMessage()) {
                'missing-source', 'unsafe-source', 'unreadable-empty-or-oversize' => $e->getMessage(),
                default => 'source-unavailable',
            };
        }
        if (! $apply) {
            return 'ready-private';
        }

        try {
            $prepared = $this->files->stage($bytes, $extension);
            try {
                return Rbac::mutate(function () use ($snapshot, $prepared) {
                    $client = $snapshot->newQuery()->whereKey($snapshot->id)->lockForUpdate()->first();
                    if (! $client || $client->file_classification !== null || $client->file_path !== $snapshot->file_path) {
                        return 'changed-retry-inventory';
                    }
                    [$bytes] = $this->storage->legacy($client->file_path);
                    if (! hash_equals($prepared['sha256'], hash('sha256', $bytes))) {
                        return 'source-checksum-changed';
                    }
                    $this->files->adopt($client, $prepared, Client::PRIVATE_FILE);
                    $client->save();
                    Rbac::audit('client.legacy_file_migrated', 'client:'.($client instanceof Client ? $client->id : $client->client_id), ['classification' => Client::PRIVATE_FILE]);

                    return 'migrated-private';
                });
            } finally {
                $this->files->cleanup($prepared['path']);
            }
        } catch (\Throwable) {
            return 'migration-failed-retry';
        }
    }
}
