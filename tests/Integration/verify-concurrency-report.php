<?php

use Tests\Support\ConcurrencyScenarios;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';

try {
    [$suite, $expected, $path, $runId] = array_slice($argv, 1, 4);
    $commit = $argv[5] ?? null;
    $catalog = ConcurrencyScenarios::for($suite);
    if (! ctype_digit($expected) || count($catalog) !== (int) $expected || ! is_file($path)) {
        throw new RuntimeException('Missing report or unexpected scenario catalog');
    }
    $report = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    $line = sprintf('%s: expected=%d executed=%d passed=%d failed=%d skipped=%d status=%s', $suite, $report['expected'] ?? -1, $report['executed'] ?? -1, $report['passed'] ?? -1, $report['failed'] ?? -1, $report['skipped'] ?? -1, $report['status'] ?? 'missing');
    echo $line."\n";
    if ($summary = getenv('GITHUB_STEP_SUMMARY')) {
        file_put_contents($summary, $line."\n\n", FILE_APPEND);
    }
    if (($report['schema'] ?? null) !== 1 || ($report['suite'] ?? null) !== $suite || ($report['run_id'] ?? null) !== $runId ||
        ($commit !== null && ($report['commit'] ?? null) !== $commit) || ($report['status'] ?? null) !== 'passed' ||
        ($report['expected'] ?? null) !== (int) $expected || ($report['executed'] ?? null) !== (int) $expected ||
        ($report['passed'] ?? null) !== (int) $expected || ($report['failed'] ?? null) !== 0 || ($report['skipped'] ?? null) !== 0 ||
        ($report['not_run'] ?? null) !== [] || ($report['errors'] ?? null) !== [] || array_keys($report['scenarios'] ?? []) !== $catalog ||
        array_filter($report['scenarios'] ?? [], fn ($state) => $state !== 'passed')) {
        throw new RuntimeException('Incomplete, failed or stale concurrency report');
    }
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR, 'Concurrency report verification failed: '.get_class($error)."\n");
    exit(1);
}
