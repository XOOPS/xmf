<?php

declare(strict_types=1);

namespace Xmf\Test\Container;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Xmf\Container\Container;
use Xmf\Container\ContainerException;
use Xmf\Container\NotFoundException;

final class ContainerPsr11Test extends TestCase
{
    #[Test]
    public function containerIsPsr11(): void
    {
        self::assertInstanceOf(ContainerInterface::class, Container::getInstance());
    }

    #[Test]
    public function exceptionsImplementPsrInterfaces(): void
    {
        self::assertInstanceOf(NotFoundExceptionInterface::class, new NotFoundException('x'));
        self::assertInstanceOf(ContainerExceptionInterface::class, new ContainerException('x'));
    }
}
