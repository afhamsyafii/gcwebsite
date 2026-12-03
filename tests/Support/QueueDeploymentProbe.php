<?php

namespace Tests\Support;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class QueueDeploymentProbe implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public function __construct(private int $duration, public int $timeout = 60) {}

    public function handle(): void
    {
        sleep($this->duration);
    }
}
