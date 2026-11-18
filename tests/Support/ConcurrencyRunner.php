<?php

namespace Tests\Support;

use PDOException;
use RuntimeException;
use Throwable;

class ConcurrencyFailure extends RuntimeException {}
class ConcurrencyTimeout extends ConcurrencyFailure {}
class ConcurrencyChildFailure extends ConcurrencyFailure
{
    public function __construct(public array $diagnostic)
    {
        parent::__construct('Independent worker failed');
    }
}

/** Standalone CLI boundary; application exception handlers must not choose our exit code. */
final class ConcurrencyRunner
{
    private static self $current;

    private array $states;

    private array $errors = [];

    private array $children = [];

    private array $cleanupCallbacks = [];

    private array $cleanupErrors = [];

    private ?string $active = null;

    private bool $finalized = false;

    private float $deadline;

    private string $runId;

    private string $report;

    public function __construct(private string $suite, array $expected, private bool $worker = false)
    {
        self::$current = $this;
        if (! $expected || count($expected) !== count(array_unique($expected))) {
            throw new ConcurrencyFailure('Invalid scenario catalog');
        }
        $this->states = array_fill_keys($expected, 'pending');
        $this->runId = getenv('CONCURRENCY_RUN_ID') ?: bin2hex(random_bytes(8));
        $dir = getenv('CONCURRENCY_REPORT_DIR') ?: dirname(__DIR__, 2).'/storage/logs/concurrency';
        $this->report = $dir.'/'.$suite.'.json';
        $this->deadline = microtime(true) + 120;
    }

    public static function current(): self
    {
        return self::$current;
    }

    public function run(callable $body): never
    {
        register_shutdown_function(function () {
            if (! $this->finalized) {
                $this->fail(new ConcurrencyFailure('Unexpected process termination before runner completion'));
                $this->finalize(1);
                exit(1);
            }
        });
        $exit = 1;
        try {
            if (! function_exists('pcntl_alarm') || ! function_exists('proc_open')) {
                throw new ConcurrencyFailure('Required pcntl/proc_open support is unavailable');
            }
            if (getenv('DB_CONNECTION') === 'mysql' && ! extension_loaded('pdo_mysql')) {
                throw new ConcurrencyFailure('Required pdo_mysql support is unavailable');
            }
            $seconds = filter_var(getenv('CONCURRENCY_TIMEOUT_SECONDS') ?: '120', FILTER_VALIDATE_INT);
            if (! $seconds || $seconds < 1 || $seconds > 240) {
                throw new ConcurrencyFailure('Runner deadline must be 1 to 240 seconds');
            }
            $this->deadline = microtime(true) + $seconds;
            pcntl_async_signals(true);
            pcntl_signal(SIGALRM, fn () => throw new ConcurrencyTimeout('Runner deadline exceeded'));
            pcntl_signal(SIGTERM, fn () => throw new ConcurrencyTimeout('Runner interrupted'));
            pcntl_alarm($seconds);
            if (! $this->worker) {
                $this->writeReport('running');
            }
            $body();
            if (! $this->worker && array_filter($this->states, fn ($s) => $s !== 'passed')) {
                throw new ConcurrencyFailure('Mandatory scenarios missing, skipped or incomplete');
            }
            if (! $this->worker && $this->children) {
                throw new ConcurrencyFailure('Independent workers remain unfinished');
            }
            $exit = 0;
        } catch (Throwable $error) {
            $this->fail($error);
        } finally {
            if (function_exists('pcntl_alarm')) {
                pcntl_alarm(0);
            }
            $exit = $this->finalize($exit);
        }
        exit($exit);
    }

    public function begin(string $id): void
    {
        if ($this->active !== null || ! isset($this->states[$id]) || $this->states[$id] !== 'pending') {
            throw new ConcurrencyFailure('Unknown, duplicate or overlapping scenario');
        }
        $this->active = $id;
        $this->states[$id] = 'running';
        $this->writeReport('running');
        echo 'BEGIN: '.$id."\n";
    }

    public function pass(string $id, string $description): void
    {
        if ($this->active !== $id || $this->states[$id] !== 'running') {
            throw new ConcurrencyFailure('Pass without matching mandatory scenario');
        }
        $this->states[$id] = 'passed';
        $this->active = null;
        $this->writeReport('running');
        echo 'PASS: '.$id.' — '.$description."\n";
    }

    public function skip(string $id): void
    {
        if (! isset($this->states[$id]) || $this->states[$id] !== 'pending') {
            throw new ConcurrencyFailure('Invalid skip');
        }
        $this->states[$id] = 'skipped';
        $this->writeReport('running');
        echo 'SKIP: '.$id." (mandatory; suite will fail)\n";
    }

    public function onCleanup(callable $callback): void
    {
        $this->cleanupCallbacks[] = $callback;
    }

    public function cleanup(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $error) {
            $this->cleanupErrors[] = ['kind' => 'cleanup_error', 'cause' => self::diagnostic($error)];
        }
    }

    public function track($process, array $pipes): array
    {
        if (! is_resource($process)) {
            throw new ConcurrencyFailure('Cannot start independent worker');
        }
        foreach ([1, 2] as $fd) {
            stream_set_blocking($pipes[$fd], false);
        }
        $this->children[(int) $process] = [$process, $pipes];

        return [$process, $pipes];
    }

    public function readLine($stream): string
    {
        while (true) {
            $remaining = $this->deadline - microtime(true);
            if ($remaining <= 0) {
                throw new ConcurrencyTimeout('Worker signal deadline exceeded');
            }
            $read = [$stream];
            $write = null;
            $except = null;
            $ready = stream_select($read, $write, $except, min(1, (int) $remaining), 100000);
            if ($ready === false) {
                throw new ConcurrencyFailure('Worker signal select failed');
            }
            if ($ready) {
                $line = fgets($stream);
                if ($line !== false) {
                    return trim($line);
                }
                if (feof($stream)) {
                    foreach ($this->children as $child) {
                        if ($child[1][1] === $stream) {
                            $this->finish($child);
                        }
                    }
                    throw new ConcurrencyFailure('Worker stream ended before expected signal');
                }
            }
        }
    }

    public function finish(array $child): void
    {
        [$process, $pipes] = $child;
        $key = (int) $process;
        $stderr = '';
        do {
            $stderr .= stream_get_contents($pipes[2]);
            $state = proc_get_status($process);
            if (! $state['running']) {
                break;
            }
            if (microtime(true) >= $this->deadline) {
                throw new ConcurrencyTimeout('Worker completion deadline exceeded');
            }
            usleep(10000);
        } while (true);
        $stderr .= stream_get_contents($pipes[2]);
        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        $closed = proc_close($process);
        unset($this->children[$key]);
        $exit = $state['exitcode'] >= 0 ? $state['exitcode'] : $closed;
        if ($exit !== 0) {
            $detail = ['kind' => 'child_failure', 'exit_code' => $exit];
            foreach (explode("\n", $stderr) as $line) {
                if (str_starts_with($line, 'CONCURRENCY_WORKER_ERROR ')) {
                    $decoded = json_decode(substr($line, strlen('CONCURRENCY_WORKER_ERROR ')), true);
                    if (is_array($decoded)) {
                        $detail['worker'] = $decoded;
                    }
                }
            }
            throw new ConcurrencyChildFailure($detail);
        }
    }

    private static function diagnostic(Throwable $error): array
    {
        $d = ['kind' => 'exception', 'class' => get_class($error)];
        if ($error instanceof ConcurrencyChildFailure) {
            return $error->diagnostic;
        }
        if ($error instanceof ConcurrencyFailure) {
            $d['kind'] = $error instanceof ConcurrencyTimeout ? 'timeout' : 'assertion';
            $d['message'] = $error->getMessage(); // Controlled harness assertions only.
        } elseif ($error instanceof PDOException) {
            $d['sqlstate'] = $error->errorInfo[0] ?? (string) $error->getCode();
            $d['driver_code'] = $error->errorInfo[1] ?? null;
            $d['kind'] = match ((int) $d['driver_code']) {
                1213 => 'deadlock', 1205 => 'lock_timeout', default => 'database_error'
            };
        }

        // Never log arbitrary exception text, SQL bindings, job objects or tokens.
        return $d;
    }

    private function fail(Throwable $error): void
    {
        if ($this->active !== null) {
            $this->states[$this->active] = 'failed';
            $this->active = null;
        }
        $d = self::diagnostic($error);
        $this->errors[] = $d;
        fwrite(STDERR, ($this->worker ? 'CONCURRENCY_WORKER_ERROR ' : 'CONCURRENCY_ERROR ').json_encode($d)."\n");
    }

    private function finalize(int $exit): int
    {
        foreach ($this->children as [$process, $pipes]) {
            try {
                $state = proc_get_status($process);
                if ($state['running']) {
                    proc_terminate($process);
                }
                foreach ($pipes as $pipe) {
                    if (is_resource($pipe)) {
                        fclose($pipe);
                    }
                }
                // Bound cleanup; a stuck child must not turn failure into a hang.
                $end = microtime(true) + 1;
                do {
                    $state = proc_get_status($process);
                    if (! $state['running']) {
                        break;
                    } usleep(10000);
                } while (microtime(true) < $end);
                if ($state['running']) {
                    proc_terminate($process, 9);
                }
                proc_close($process);
            } catch (Throwable $error) {
                $this->cleanupErrors[] = ['kind' => 'cleanup_error', 'cause' => self::diagnostic($error)];
            }
        }
        $this->children = [];
        foreach (array_reverse($this->cleanupCallbacks) as $callback) {
            try {
                $callback();
            } catch (Throwable $error) {
                $this->cleanupErrors[] = ['kind' => 'cleanup_error', 'cause' => self::diagnostic($error)];
            }
        }
        $this->errors = array_merge($this->errors, $this->cleanupErrors);
        if ($this->errors) {
            $exit = 1;
        }
        if (! $this->worker) {
            try {
                $this->writeReport($exit === 0 ? 'passed' : 'failed');
            } catch (Throwable) {
                fwrite(STDERR, "CONCURRENCY_ERROR report_write_failed\n");
                $exit = 1;
            }
        }
        $this->finalized = true;

        return $exit;
    }

    private function writeReport(string $status): void
    {
        $counts = array_count_values($this->states);
        $d = ['schema' => 1, 'commit' => getenv('CONCURRENCY_COMMIT_SHA') ?: null, 'suite' => $this->suite, 'run_id' => $this->runId, 'status' => $status,
            'expected' => count($this->states), 'executed' => ($counts['passed'] ?? 0) + ($counts['failed'] ?? 0) + ($counts['running'] ?? 0),
            'passed' => $counts['passed'] ?? 0, 'failed' => $counts['failed'] ?? 0, 'skipped' => $counts['skipped'] ?? 0,
            'not_run' => array_keys(array_filter($this->states, fn ($s) => $s === 'pending')), 'scenarios' => $this->states, 'errors' => $this->errors];
        $dir = dirname($this->report);
        if (! is_dir($dir) && ! mkdir($dir, 0770, true) && ! is_dir($dir)) {
            throw new ConcurrencyFailure('Cannot create report directory');
        }
        $tmp = $this->report.'.'.getmypid().'.tmp';
        if (file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n") === false || ! rename($tmp, $this->report)) {
            throw new ConcurrencyFailure('Cannot persist scenario report');
        }
        if ($status !== 'running') {
            echo 'CONCURRENCY_SUMMARY '.json_encode($d)."\n";
        }
    }
}
