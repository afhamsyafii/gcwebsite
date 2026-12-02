<?php

use Tests\Support\ConcurrencyScenarios;

// This is a dedicated negative-control harness, not a deliberate application test failure.
$root = dirname(__DIR__, 2);
require_once $root.'/tests/Support/ConcurrencyRunner.php';
require_once $root.'/tests/Support/ConcurrencyScenarios.php';
$directory = sys_get_temp_dir().'/gc-concurrency-controls-'.bin2hex(random_bytes(6));
mkdir($directory, 0770, true);
$results = [];
$currentControl = 'startup';
try {
    foreach (['assertion', 'exception', 'error', 'cleanup-only', 'child', 'missing', 'partial', 'timeout', 'child-timeout', 'early-exit', 'skip', 'cleanup', 'deadlock', 'lock-timeout', 'success'] as $mode) {
        $currentControl = $mode;
        $environment = array_merge(getenv(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'MAIL_MAILER' => 'array', 'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'CONCURRENCY_TIMEOUT_SECONDS' => '2', 'CONCURRENCY_REPORT_DIR' => $directory.'/'.$mode, 'CONCURRENCY_RUN_ID' => $mode]);
        $process = proc_open([PHP_BINARY, $root.'/tests/Support/concurrency-control-fixture.php', $mode], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $environment);
        if (! is_resource($process)) {
            throw new RuntimeException('Cannot launch negative control');
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        $report = json_decode(file_get_contents($directory.'/'.$mode.'/control.json'), true, 512, JSON_THROW_ON_ERROR);
        $passed = $mode === 'success' ? $exit === 0 && $report['status'] === 'passed' && $report['passed'] === 2 : $exit !== 0 && $report['status'] === 'failed';
        if (str_contains($stdout.$stderr, 'Sensitive') || str_contains($stdout.$stderr, 'secret')) {
            $passed = false;
        }
        if ($mode === 'child') {
            $passed = $passed && $report['errors'][0]['kind'] === 'child_failure' && $report['errors'][0]['exit_code'] === 7;
        }
        if (in_array($mode, ['timeout', 'child-timeout'])) {
            $passed = $passed && $report['errors'][0]['kind'] === 'timeout';
        }
        if ($mode === 'skip') {
            $passed = $passed && $report['skipped'] === 1;
        }
        if ($mode === 'cleanup') {
            $passed = $passed && $report['errors'][0]['message'] === 'Original failure survives cleanup' && $report['errors'][1]['kind'] === 'cleanup_error';
        }
        if (in_array($mode, ['deadlock', 'lock-timeout'])) {
            $passed = $passed && $report['errors'][0]['kind'] === str_replace('-', '_', $mode);
        }
        if (! $passed) {
            throw new RuntimeException('Runner control failed: '.$mode);
        }
        $results[] = ['control' => $mode, 'exit' => $exit, 'verified' => true];
        echo 'PASS: runner-control '.$mode.' exit='.$exit."\n";
    }
    // Actual suite entry points must reject missing isolation prerequisites, before DB access.
    foreach (['staff' => 28, 'rbac' => 6, 'publishing' => 18, 'website' => 28, 'branding' => 8] as $suite => $count) {
        $currentControl = 'prerequisite-'.$suite;
        $environment = array_merge(getenv(), ['RBAC_CONCURRENCY_TEST' => '0', 'CONCURRENCY_REPORT_DIR' => $directory.'/prerequisite-'.$suite]);
        $process = proc_open([PHP_BINARY, $root.'/tests/Integration/'.$suite.'-concurrency.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $environment);
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        $report = json_decode(file_get_contents($directory.'/prerequisite-'.$suite.'/'.$suite.'.json'), true, 512, JSON_THROW_ON_ERROR);
        if ($exit === 0 || $report['expected'] !== $count || $report['executed'] !== 0 || $report['status'] !== 'failed') {
            throw new RuntimeException('Prerequisite control failed: '.$suite);
        }
        $results[] = ['control' => 'prerequisite-'.$suite, 'exit' => $exit, 'verified' => true];
        echo 'PASS: runner-control prerequisite-'.$suite.' exit='.$exit."\n";
    }
    // Inject a parent assertion into temporary copies of each real entry point,
    // after Laravel bootstrap. The application suite source is never changed.
    foreach (['staff', 'rbac', 'publishing', 'website', 'branding'] as $suite) {
        $currentControl = 'actual-parent-'.$suite;
        $source = file_get_contents($root.'/tests/Integration/'.$suite.'-concurrency.php');
        $source = str_replace(['dirname(__DIR__, 2)', 'dirname(__DIR__)'], [var_export($root, true), var_export($root.'/tests', true)], $source);
        $source = str_replace('$app->make(Kernel::class)->bootstrap();', '$app->make(Kernel::class)->bootstrap();'."\n"."throw new ConcurrencyFailure('Synthetic post-bootstrap runner assertion');", $source);
        $copy = $directory.'/actual-'.$suite.'.php';
        file_put_contents($copy, $source);
        $env = array_merge(getenv(), ['APP_ENV' => 'testing', 'RBAC_CONCURRENCY_TEST' => '1', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '9', 'DB_DATABASE' => 'gc_rbac_controls_never_connected', 'MAIL_MAILER' => 'array', 'CONCURRENCY_REPORT_DIR' => $directory.'/actual-'.$suite]);
        if ($suite === 'website') {
            $env['DB_DATABASE'] = 'gc_rbac_website_controls_never_connected';
            $env['QUEUE_CONNECTION'] = 'database';
        }
        if ($suite === 'branding') {
            $env['DB_DATABASE'] = 'gc_rbac_branding_controls_never_connected';
            $env['BRANDING_TEST_ROOT'] = '/tmp/gc-branding-mariadb-controls';
        }
        $process = proc_open([PHP_BINARY, $copy], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        $report = json_decode(file_get_contents($directory.'/actual-'.$suite.'/'.$suite.'.json'), true, 512, JSON_THROW_ON_ERROR);
        if ($exit === 0 || ($report['errors'][0]['message'] ?? '') !== 'Synthetic post-bootstrap runner assertion') {
            throw new RuntimeException('Post-bootstrap runner control failed');
        }
        $results[] = ['control' => 'actual-parent-'.$suite, 'exit' => $exit, 'verified' => true];
        echo 'PASS: runner-control actual-parent-'.$suite.' exit='.$exit."\n";
    }
    $catalog = ConcurrencyScenarios::for('staff');
    $staffCount = count($catalog);
    $complete = ['schema' => 1, 'suite' => 'staff', 'commit' => str_repeat('a', 40), 'run_id' => 'control-verifier', 'status' => 'passed', 'expected' => $staffCount, 'executed' => $staffCount, 'passed' => $staffCount, 'failed' => 0, 'skipped' => 0, 'not_run' => [], 'scenarios' => array_fill_keys($catalog, 'passed'), 'errors' => []];
    foreach (['success', 'missing-case', 'partial-count', 'stale-run', 'stale-commit', 'running', 'skipped', 'missing-report'] as $variant) {
        $currentControl = 'verifier-'.$variant;
        $report = $complete;
        switch ($variant) {
            case 'missing-case': array_pop($report['scenarios']);
                break;
            case 'partial-count': $report['executed'] = 13;
                break;
            case 'stale-run': $report['run_id'] = 'old-run';
                break;
            case 'stale-commit': $report['commit'] = str_repeat('b', 40);
                break;
            case 'running': $report['status'] = 'running';
                break;
            case 'skipped': $report['skipped'] = 1;
                break;
        }
        $path = $directory.'/verifier.json';
        file_put_contents($path, json_encode($report));
        if ($variant === 'missing-report') {
            unlink($path);
        }
        $process = proc_open([PHP_BINARY, $root.'/tests/Integration/verify-concurrency-report.php', 'staff', (string) $staffCount, $path, 'control-verifier', str_repeat('a', 40)], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        if (($variant === 'success') !== ($exit === 0)) {
            throw new RuntimeException('Report verifier control failed');
        }
        $results[] = ['control' => 'verifier-'.$variant, 'exit' => $exit, 'verified' => true];
        echo 'PASS: runner-control verifier-'.$variant.' exit='.$exit."\n";
    }
    echo 'RUNNER_CONTROLS '.json_encode(['passed' => count($results), 'results' => $results])."\n";
    exit(0);
} catch (Throwable $error) {
    // Harness-generated labels only, no child exception text or SQL bindings.
    fwrite(STDERR, 'Runner negative-control verification failed: '.$currentControl.' '.get_class($error)."\n");
    exit(1);
}
