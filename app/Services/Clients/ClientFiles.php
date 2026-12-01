<?php

namespace App\Services\Clients;

use App\Models\Client;
use App\Models\ClientHistoricalFile;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use App\Support\SafeUrls;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class ClientFiles
{
    public function __construct(private FileStorage $storage) {}

    public function save(User $actor, string $epoch, ?int $id, ?string $version, string $name, ?UploadedFile $file, ?bool $publish, array $details = []): Client
    {
        if ($id === null && ! $file) {
            throw ValidationException::withMessages(['file_path' => 'Upload a Client logo.']);
        }
        $permission = $id === null ? 'clients.create' : 'clients.update';
        Gate::forUser($actor)->authorize($permission);
        if ($publish === true) {
            Gate::forUser($actor)->authorize('clients.publish');
        }
        if (array_key_exists('website_url', $details) && $details['website_url'] !== null && ! SafeUrls::external($details['website_url'])) {
            throw ValidationException::withMessages(['website_url' => 'Enter a valid HTTP or HTTPS website URL.']);
        }

        $prepared = null;
        try {
            if ($file) {
                [$bytes, $extension] = $this->storage->upload($file);
                $prepared = $this->stage($bytes, $extension);
            }

            return Rbac::mutate(function () use ($actor, $epoch, $id, $version, $name, $publish, $prepared, $permission, $details) {
                $actor = Administration::actor($actor, $epoch, $permission);
                $client = $id === null ? new Client : $this->current($id, $version);
                $wasPublic = $client->file_classification === Client::PUBLIC_BRANDING;
                $willPublish = $publish ?? $wasPublic;
                if ($wasPublic || $willPublish) {
                    Gate::forUser($actor)->authorize('clients.publish');
                }
                if ($willPublish && ! $prepared && (! $client->hasProcessedLogo() || $this->readVerified($client) === null)) {
                    throw ValidationException::withMessages(['file_path' => 'Upload a new, valid logo before publishing this record.']);
                }

                $client->client_name = $name;
                if (array_key_exists('website_url', $details)) {
                    $client->website_url = $details['website_url'];
                }
                if (array_key_exists('sort_order', $details)) {
                    $client->sort_order = $details['sort_order'];
                }
                $classification = $willPublish ? Client::PUBLIC_BRANDING : Client::HIDDEN_BRANDING;
                if ($prepared) {
                    $this->adopt($client, $prepared, $classification);
                } elseif ($client->hasProcessedLogo()) {
                    $client->file_classification = $classification;
                }
                $client->save();
                Rbac::audit($id === null ? 'client.created' : 'client.updated', 'client:'.$client->id, [
                    'file_replaced' => $prepared !== null,
                    'classification' => $client->file_classification,
                ], $actor->id);

                return $client;
            });
        } finally {
            if ($prepared) {
                $this->cleanup($prepared['path']);
            }
        }
    }

    public function delete(User $actor, string $epoch, int $id, string $version): void
    {
        Rbac::mutate(function () use ($actor, $epoch, $id, $version) {
            $actor = Administration::actor($actor, $epoch, 'clients.delete');
            $client = $this->current($id, $version);
            if ($client->file_classification === Client::PUBLIC_BRANDING) {
                Gate::forUser($actor)->authorize('clients.publish');
            }
            $this->preserveOrRetire($client);
            $client->delete();
            Rbac::audit('client.deleted', 'client:'.$id, [], $actor->id);
        });
    }

    public function download(User $actor, string $epoch, int $id): array
    {
        return Rbac::mutate(function () use ($actor, $epoch, $id) {
            $actor = Administration::actor($actor, $epoch, 'clients.view', 'clients.download');
            $client = Client::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($client->file_classification, [Client::PRIVATE_FILE, Client::HIDDEN_BRANDING], true), 404);
            $bytes = $this->verifiedBytes($client);
            Rbac::audit($client->hasProcessedLogo() ? 'client.logo_downloaded' : 'client.document_downloaded', 'client:'.$id, [], $actor->id);

            return [$bytes, 'client-document.'.pathinfo($client->file_path, PATHINFO_EXTENSION)];
        });
    }

    public function branding(Client $client, string $asset): array
    {
        $type = $this->storage->imageType($asset);
        abort_unless($type && $client->file_classification === Client::PUBLIC_BRANDING
            && hash_equals($client->file_path, $asset), 404);

        return [$this->verifiedBytes($client), $type];
    }

    public function historicalDownload(User $actor, string $epoch, int $id): array
    {
        return Rbac::mutate(function () use ($actor, $epoch, $id) {
            $actor = Administration::actor($actor, $epoch, 'clients.view', 'clients.download');
            $record = ClientHistoricalFile::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($record->file_classification === Client::PRIVATE_FILE, 404);
            $bytes = $this->verifiedBytes($record);
            Rbac::audit('client.document_downloaded', 'client:'.$record->client_id, ['historical_file_id' => $id], $actor->id);

            return [$bytes, 'client-document.'.pathinfo($record->file_path, PATHINFO_EXTENSION)];
        });
    }

    public function preview(User $actor, string $epoch, int $id): array
    {
        return Rbac::mutate(function () use ($actor, $epoch, $id) {
            Administration::actor($actor, $epoch, 'clients.view');
            $client = Client::whereKey($id)->lockForUpdate()->firstOrFail();
            $type = $this->storage->imageType($client->file_path);
            abort_unless($type && $client->hasProcessedLogo(), 404);

            return [$this->verifiedBytes($client), $type];
        });
    }

    public function available(Client|ClientHistoricalFile $client): bool
    {
        if (! in_array($client->file_classification, [Client::PRIVATE_FILE, Client::HIDDEN_BRANDING, Client::PUBLIC_BRANDING], true)) {
            return false;
        }
        try {
            return is_file($this->storage->path($client->file_path));
        } catch (RuntimeException) {
            return false;
        }
    }

    public function catalogue(?Cursor $cursor = null): array
    {
        $rows = Client::query()->where('file_classification', Client::PUBLIC_BRANDING)
            ->orderBy('sort_order')->orderBy('id')
            ->cursorPaginate(24, ['id', 'sort_order', 'client_name', 'website_url', 'file_path', 'file_sha256'], 'client_logos', $cursor);
        $logos = [];
        foreach ($rows as $row) {
            if ($this->storage->imageType($row->file_path) && $this->readVerified($row) !== null) {
                $logos[] = [
                    'name' => $row->client_name,
                    'website' => SafeUrls::external($row->website_url),
                    'image' => route('clients.branding', [$row->id, $row->file_path]),
                ];
            }
        }

        return [
            'clientLogos' => $logos,
            'clientLogoPrevious' => $rows->previousPageUrl(),
            'clientLogoNext' => $rows->nextPageUrl(),
        ];
    }

    private function verifiedBytes(Client|ClientHistoricalFile $client): string
    {
        $bytes = $this->readVerified($client);
        abort_if($bytes === null, 404);

        return $bytes;
    }

    private function readVerified(Client|ClientHistoricalFile $client): ?string
    {
        if (! is_string($client->file_sha256)) {
            return null;
        }
        try {
            $bytes = $this->storage->read($this->storage->path($client->file_path));
        } catch (RuntimeException) {
            return null;
        }

        return hash_equals($client->file_sha256, hash('sha256', $bytes)) ? $bytes : null;
    }

    private function current(int $id, ?string $version): Client
    {
        $client = Client::whereKey($id)->lockForUpdate()->firstOrFail();
        abort_unless(is_string($version) && hash_equals(Administration::version($client), $version), 409, 'The Client changed. Reload before continuing.');

        return $client;
    }

    public function stage(string $bytes, string $extension): array
    {
        $path = Str::uuid().'.'.$extension;
        $target = $this->storage->path($path, createRoot: true);
        DB::table('client_file_tasks')->insert(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        $stream = @fopen($target, 'xb');
        if (! $stream) {
            // A pre-existing path belongs to someone else. Never delete it.
            if (file_exists($target) || is_link($target)) {
                DB::table('client_file_tasks')->where('path', $path)->delete();
            } else {
                $this->cleanup($path);
            }
            throw new ProcessingFailure('The Client file could not be written.');
        }

        try {
            try {
                if (! @chmod($target, 0600) || fwrite($stream, $bytes) !== strlen($bytes) || ! fflush($stream)) {
                    throw new ProcessingFailure('The Client file could not be written.');
                }
            } finally {
                fclose($stream);
            }
            $prepared = ['path' => $path, 'sha256' => hash('sha256', $bytes)];
            $this->verify($prepared);

            return $prepared;
        } catch (Throwable $e) {
            $this->cleanup($path);
            throw $e;
        }
    }

    private function verify(array $prepared): void
    {
        $actual = $this->storage->read($this->storage->path($prepared['path']));
        if (! hash_equals($prepared['sha256'], hash('sha256', $actual))) {
            throw new ProcessingFailure('Client file checksum mismatch.');
        }
    }

    public function adopt(Client|ClientHistoricalFile $client, array $prepared, string $classification): void
    {
        $journal = DB::table('client_file_tasks')->where('path', $prepared['path']);
        if (! $journal->lockForUpdate()->first()) {
            throw new ProcessingFailure('Prepared Client file is unavailable.');
        }
        $this->verify($prepared);
        if ($client instanceof Client) {
            $this->preserveOrRetire($client, migrating: $classification === Client::PRIVATE_FILE);
        }
        $client->forceFill([
            'file_path' => $prepared['path'],
            'file_sha256' => $prepared['sha256'],
            'file_classification' => $classification,
        ]);
        $journal->delete();
    }

    private function preserveOrRetire(Client $client, bool $migrating = false): void
    {
        if (! $client->exists || $migrating) {
            return;
        }
        if (! $client->hasProcessedLogo()) {
            if ($client->file_path !== '') {
                ClientHistoricalFile::create(['client_id' => $client->id] + $client->only(['file_path', 'file_sha256', 'file_classification']));
            }

            return;
        }
        $path = $client->file_path;
        if (! Str::isUuid(pathinfo($path, PATHINFO_FILENAME)) || strlen($path) > 64) {
            return;
        }
        DB::table('client_file_tasks')->insertOrIgnore(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        DB::afterCommit(fn () => $this->cleanup($path));
    }

    public function cleanup(string $path): bool
    {
        try {
            return Rbac::mutate(function () use ($path) {
                $journal = DB::table('client_file_tasks')->where('path', $path);
                if (! $journal->lockForUpdate()->first()) {
                    return true;
                }
                if (Client::where('file_path', $path)->exists() || ClientHistoricalFile::where('file_path', $path)->exists()) {
                    return false;
                }
                $file = $this->storage->path($path, createRoot: true);
                if (is_file($file) && ! @unlink($file)) {
                    return false;
                }
                $journal->delete();

                return true;
            });
        } catch (Throwable) {
            return false;
        }
    }
}
