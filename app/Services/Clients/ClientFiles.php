<?php

namespace App\Services\Clients;

use App\Models\Client;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class ClientFiles
{
    public function __construct(private FileStorage $storage) {}

    public function save(User $actor, string $epoch, ?int $id, ?string $version, string $name, ?UploadedFile $file, bool $publish): Client
    {
        $permissions = [$id === null ? 'clients.create' : 'clients.update'];
        if ($publish) {
            $permissions[] = 'clients.publish';
        }
        foreach ($permissions as $permission) {
            Gate::forUser($actor)->authorize($permission);
        }

        $prepared = null;
        try {
            if ($file) {
                [$bytes, $extension] = $this->storage->upload($file, $publish);
                $prepared = $this->stage($bytes, $extension);
            }

            return Rbac::mutate(function () use ($actor, $epoch, $id, $version, $name, $publish, $prepared, $permissions) {
                $actor = Administration::actor($actor, $epoch, ...$permissions);
                $client = $id === null ? new Client : $this->current($id, $version);
                $classification = $publish ? Client::PUBLIC_BRANDING : Client::PRIVATE_FILE;
                $client->client_name = $name;
                if ($prepared) {
                    $this->adopt($client, $prepared, $classification);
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
            $this->retire($client);
            $client->delete();
            Rbac::audit('client.deleted', 'client:'.$id, [], $actor->id);
        });
    }

    public function download(User $actor, string $epoch, int $id): array
    {
        return Rbac::mutate(function () use ($actor, $epoch, $id) {
            $actor = Administration::actor($actor, $epoch, 'clients.view', 'clients.download');
            $client = Client::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($client->file_classification === Client::PRIVATE_FILE, 404);
            $bytes = $this->verifiedBytes($client);
            Rbac::audit('client.document_downloaded', 'client:'.$id, [], $actor->id);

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

    public function available(Client $client): bool
    {
        if (! in_array($client->file_classification, [Client::PRIVATE_FILE, Client::PUBLIC_BRANDING], true)) {
            return false;
        }
        try {
            return is_file($this->storage->path($client->file_path));
        } catch (RuntimeException) {
            return false;
        }
    }

    private function verifiedBytes(Client $client): string
    {
        try {
            $bytes = $this->storage->read($this->storage->path($client->file_path));
        } catch (RuntimeException) {
            abort(404);
        }
        abort_unless(is_string($client->file_sha256) && hash_equals($client->file_sha256, hash('sha256', $bytes)), 404);

        return $bytes;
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

    public function adopt(Client $client, array $prepared, string $classification): void
    {
        $journal = DB::table('client_file_tasks')->where('path', $prepared['path']);
        if (! $journal->lockForUpdate()->first()) {
            throw new ProcessingFailure('Prepared Client file is unavailable.');
        }
        $this->verify($prepared);
        $this->retire($client);
        $client->forceFill([
            'file_path' => $prepared['path'],
            'file_sha256' => $prepared['sha256'],
            'file_classification' => $classification,
        ]);
        $journal->delete();
    }

    private function retire(Client $client): void
    {
        if (! in_array($client->file_classification, [Client::PRIVATE_FILE, Client::PUBLIC_BRANDING], true)) {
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
                if (Client::where('file_path', $path)->exists()) {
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
