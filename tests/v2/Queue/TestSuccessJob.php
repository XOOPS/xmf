<?php

declare(strict_types=1);

namespace Xmf\Test\Queue;

use Xmf\Container\Container;
use Xmf\Queue\JobInterface;

final class TestSuccessJob implements JobInterface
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
