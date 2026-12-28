<?php

declare(strict_types=1);

namespace Xmf\Test\Queue;

use Xmf\Container\Container;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;

#[QueuedJob(queue: 'email', retries: 5, backoff: 30, timeout: 120)]
final class TestAttributedJob implements JobInterface
{
    public function __construct(private readonly string $id)
    {
    }

    public function handle(Container $c): void
    {
    }

    public function getId(): string
    {
        return $this->id;
    }
}
