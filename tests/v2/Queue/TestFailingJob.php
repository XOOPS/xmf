<?php

declare(strict_types=1);

namespace Xmf\Test\Queue;

use Xmf\Container\Container;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;

#[QueuedJob(retries: 3, backoff: 10)]
final class TestFailingJob implements JobInterface
{
    public function __construct(
        private readonly string $id,
        private readonly string $message = 'Job failed',
    ) {
    }

    public function handle(Container $c): void
    {
        throw new \RuntimeException($this->message);
    }

    public function getId(): string
    {
        return $this->id;
    }
}
