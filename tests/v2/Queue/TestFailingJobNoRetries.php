<?php

declare(strict_types=1);

namespace Xmf\Test\Queue;

use Xmf\Container\Container;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;

#[QueuedJob(retries: 1, backoff: 0)]
final class TestFailingJobNoRetries implements JobInterface
{
    public function __construct(private readonly string $id)
    {
    }

    public function handle(Container $c): void
    {
        throw new \RuntimeException('Job exploded');
    }

    public function getId(): string
    {
        return $this->id;
    }
}
