<?php

use Illuminate\Contracts\Console\Kernel;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;

require_once __DIR__.'/ConcurrencyRunner.php';
$mode = $argv[1] ?? '';
$runner = new ConcurrencyRunner('control', ['first', 'second']);
$runner->run(function () use ($runner, $mode) {
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if ($mode === 'missing') {
        return;
    }
    $runner->begin('first');
    switch ($mode) {
        case 'assertion': throw new ConcurrencyFailure('Synthetic parent assertion');
        case 'error': throw new TypeError('Sensitive fixture text must not be logged');
        case 'cleanup-only': $runner->onCleanup(fn () => throw new LogicException('Sensitive cleanup fixture'));
            break;
        case 'exception': throw new LogicException('Sensitive fixture text must not be logged');
        case 'child':
        case 'child-timeout':
            $process = proc_open([PHP_BINARY, '-r', $mode === 'child' ? 'exit(7);' : 'sleep(20);'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $child = $runner->track($process, $pipes);
            $runner->finish($child);
            break;
        case 'timeout': sleep(20);
            break;
        case 'early-exit': exit(0);
        case 'cleanup':
            $runner->onCleanup(fn () => throw new LogicException('Sensitive cleanup fixture'));
            throw new ConcurrencyFailure('Original failure survives cleanup');
        case 'deadlock':
        case 'lock-timeout':
            $error = new PDOException('Sensitive SQL fixture must not be logged');
            $error->errorInfo = $mode === 'deadlock' ? ['40001', 1213, 'secret'] : ['HY000', 1205, 'secret'];
            throw $error;
    }
    $runner->pass('first', 'Control first case');
    if ($mode === 'partial') {
        return;
    }
    if ($mode === 'skip') {
        $runner->skip('second');

        return;
    }
    $runner->begin('second');
    $runner->pass('second', 'Control second case');
});
