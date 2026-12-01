<?php

use App\Models\Client;
use App\Models\ClientHistoricalFile;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Clients\ClientFiles;
use App\Services\Website\Administration;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';

$runner = new ConcurrencyRunner('clients', ConcurrencyScenarios::for('clients'), ($argv[1] ?? '') === '--worker');
$runner->run(function () use ($runner, $argv) {
    $storage = getenv('CLIENT_CONCURRENCY_STORAGE');
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing'
        || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1'
        || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_clients_') || getenv('MAIL_MAILER') !== 'array'
        || ! preg_match('~^/tmp/gc-clients-concurrency-[A-Za-z0-9_-]+$~D', (string) $storage) || is_link($storage)) {
        throw new ConcurrencyFailure('Isolated Client MariaDB and storage fixtures required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    config(['filesystems.disks.client_files.root' => $storage]);
    $files = app(ClientFiles::class);

    function clientsVerify(bool $value, string $message): void
    {
        if (! $value) {
            throw new ConcurrencyFailure($message);
        }
    }
    function clientsSay(string $message): void
    {
        echo $message."\n";
        flush();
    }
    function clientsAwait(array $worker, string $message): void
    {
        $actual = ConcurrencyRunner::current()->readLine($worker[1][1]);
        clientsVerify($actual === $message, "Expected $message, received $actual.");
    }
    function clientsReplace(ClientFiles $files, User $actor, ?int $id, ?string $version, string $name): Client
    {
        $file = new UploadedFile(public_path('img/default-logo.png'), 'fixture.png', null, null, true);

        return $files->save($actor, $actor->auth_version, $id, $version, $name, $file, null);
    }
    function clientsWorker(string $mode, User $actor, Client $record, string $version): array
    {
        $process = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, (string) $actor->id, (string) $record->id, $version],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());

        return ConcurrencyRunner::current()->track($process, $pipes);
    }

    if (($argv[1] ?? '') === '--worker') {
        [$mode, $actorId, $id, $version] = array_slice($argv, 2);
        $actor = User::findOrFail((int) $actorId);
        $operation = function (string $op) use ($files, $actor, $id, $version) {
            match ($op) {
                'replace' => clientsReplace($files, $actor, (int) $id, $version, 'Synthetic winning replacement'),
                'publish' => $files->save($actor, $actor->auth_version, (int) $id, $version, 'Published fixture', null, true),
                'hide' => $files->save($actor, $actor->auth_version, (int) $id, $version, 'Hidden fixture', null, false),
                'delete' => $files->delete($actor, $actor->auth_version, (int) $id, $version),
                'download' => clientsVerify(str_contains($files->download($actor, $actor->auth_version, (int) $id)[0], 'Synthetic original'), 'Unexpected accepted bytes.'),
                'revoke' => Rbac::revoke($actor),
                default => throw new ConcurrencyFailure('Unsupported Client operation.'),
            };
        };
        try {
            if (str_ends_with($mode, '-held')) {
                Rbac::mutate(function () use ($mode, $operation) {
                    $operation(substr($mode, 0, -5));
                    clientsSay('held');
                    clientsVerify(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing held release.');
                });
            } else {
                $announced = false;
                DB::connection()->beforeExecuting(function ($sql) use (&$announced, $mode) {
                    if (! $announced && str_contains($sql, 'rbac_state') && str_contains(strtolower($sql), 'for update')) {
                        $announced = true;
                        if ($mode === 'replace-staged') {
                            clientsSay('staged');
                            clientsVerify(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing staged release.');
                        }
                        clientsSay('attempting');
                    }
                });
                $operation($mode === 'replace-staged' ? 'replace' : $mode);
            }
            clientsSay('ok');
        } catch (AuthenticationException) {
            clientsSay('blocked:stale-epoch');
        } catch (ModelNotFoundException) {
            clientsSay('blocked:404');
        } catch (HttpException $e) {
            clientsSay('blocked:'.$e->getStatusCode());
        }

        return;
    }

    clientsVerify(User::count() === 0 && Client::count() === 0 && ! is_dir($storage), 'Use fresh test database and nonexistent dedicated directory.');
    $actor = User::factory()->create();
    clientsVerify(Artisan::call('rbac:super-admin', ['user' => $actor->id, '--reviewed' => true]) === 0, 'Could not create synthetic root.');

    foreach (ConcurrencyScenarios::for('clients') as $case) {
        $runner->begin($case);
        $actor->refresh();
        if (str_starts_with($case, 'document.')) {
            $prepared = $files->stage("%PDF-1.4\n% Synthetic original\n%%EOF\n", 'pdf');
            $record = Rbac::mutate(function () use ($files, $prepared) {
                $record = new Client(['client_name' => 'Historical fixture']);
                $files->adopt($record, $prepared, Client::PRIVATE_FILE);
                $record->save();

                return $record->fresh();
            });
        } else {
            $record = clientsReplace($files, $actor, null, null, 'Synthetic original')->fresh();
        }
        $version = Administration::version($record);
        [$held, $pending, $expected] = match ($case) {
            'replacement.competing' => ['replace-held', 'replace', 'blocked:409'],
            'document.delete-first' => ['delete-held', 'download', 'blocked:404'],
            'document.download-first' => ['download-held', 'delete', 'ok'],
            'document.revocation' => ['revoke-held', 'download', 'blocked:stale-epoch'],
            'publication.competing' => ['publish-held', 'hide', 'blocked:409'],
        };
        $second = null;
        if ($case === 'replacement.competing') {
            $second = clientsWorker('replace-staged', $actor, $record, $version);
            clientsAwait($second, 'staged');
        }
        $first = clientsWorker($held, $actor, $record, $version);
        clientsAwait($first, 'held');
        if ($second) {
            fwrite($second[1][0], "continue\n");
            fflush($second[1][0]);
        } else {
            $second = clientsWorker($pending, $actor, $record, $version);
        }
        clientsAwait($second, 'attempting');
        clientsVerify(Storage::disk('client_files')->exists($record->file_path), 'Previous bytes disappeared before commit.');
        fwrite($first[1][0], "continue\n");
        fflush($first[1][0]);
        clientsAwait($first, 'ok');
        clientsAwait($second, $expected);
        $runner->finish($first);
        $runner->finish($second);

        $current = $record->fresh();
        if ($case === 'replacement.competing') {
            clientsVerify($current && $current->file_path !== $record->file_path && Storage::disk('client_files')->exists($current->file_path)
                && ! Storage::disk('client_files')->exists($record->file_path) && DB::table('client_file_tasks')->count() === 0, 'Concurrent replacement storage is inconsistent.');
        } elseif ($case === 'publication.competing') {
            clientsVerify($current && $current->file_classification === Client::PUBLIC_BRANDING && $current->file_path === $record->file_path
                && Storage::disk('client_files')->exists($record->file_path), 'A stale hide changed the committed publication.');
        } elseif ($case !== 'document.revocation') {
            clientsVerify(! $current && Storage::disk('client_files')->exists($record->file_path)
                && ClientHistoricalFile::where('client_id', $record->id)->where('file_path', $record->file_path)->exists(), 'Committed deletion did not preserve historical bytes.');
            $audits = DB::table('security_audit_logs')->where('action', 'client.document_downloaded')->where('subject', 'client:'.$record->id)->count();
            clientsVerify($audits === ($case === 'document.download-first' ? 1 : 0), 'Unexpected download authorization outcome.');
        } else {
            clientsVerify($current && Storage::disk('client_files')->exists($record->file_path)
                && ! DB::table('security_audit_logs')->where('action', 'client.document_downloaded')->where('subject', 'client:'.$record->id)->exists(), 'Revoked request returned or removed bytes.');
        }
        $runner->pass($case, 'Independent sessions observed commit ordering, authorization and managed file consistency.');
    }
});
