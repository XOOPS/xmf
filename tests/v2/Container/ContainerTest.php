<?php

declare(strict_types=1);

namespace Xmf\Test\Container;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Container\ContainerException;
use Xmf\Container\NotFoundException;

final class ContainerTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        // Use reflection to reset the singleton for each test
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);
        $this->container = Container::getInstance();
    }

    public function testGetInstanceReturnsSameInstance(): void
    {
        $a = Container::getInstance();
        $b = Container::getInstance();
        $this->assertSame($a, $b);
    }

    public function testFactoryCreatesNewInstanceEachTime(): void
    {
        $this->container->factory('counter', function (Container $c): object {
            return new \stdClass();
        });

        $a = $this->container->get('counter');
        $b = $this->container->get('counter');
        $this->assertNotSame($a, $b);
    }

    public function testSingletonReturnsSameInstance(): void
    {
        $this->container->singleton('service', function (Container $c): object {
            return new \stdClass();
        });

        $a = $this->container->get('service');
        $b = $this->container->get('service');
        $this->assertSame($a, $b);
    }

    public function testHasReturnsTrueForRegistered(): void
    {
        $this->container->factory('test', fn(Container $c) => 'value');
        $this->assertTrue($this->container->has('test'));
    }

    public function testHasReturnsFalseForMissing(): void
    {
        $this->assertFalse($this->container->has('nonexistent'));
    }

    public function testGetThrowsOnMissingId(): void
    {
        $this->expectException(NotFoundException::class);
        $this->container->get('missing');
    }

    public function testImplementsPsrContainer(): void
    {
        $this->assertInstanceOf(\Psr\Container\ContainerInterface::class, $this->container);
    }

    public function testWrapsFactoryFailureAsPsrContainerException(): void
    {
        $this->container->factory('broken', static function (): never {
            throw new \LogicException('broken dependency');
        });

        try {
            $this->container->get('broken');
            $this->fail('Expected container resolution to fail.');
        } catch (ContainerException $exception) {
            $this->assertInstanceOf(\Psr\Container\ContainerExceptionInterface::class, $exception);
            $this->assertInstanceOf(\LogicException::class, $exception->getPrevious());
        }
    }

    public function testFactoryReceivesContainer(): void
    {
        $this->container->singleton('dep', fn(Container $c) => 'dependency');
        $this->container->factory('svc', function (Container $c): string {
            return 'got: ' . $c->get('dep');
        });

        $this->assertSame('got: dependency', $this->container->get('svc'));
    }

    public function testSingletonGarbageCollectsFactory(): void
    {
        $callCount = 0;
        $this->container->singleton('gc', function (Container $c) use (&$callCount): string {
            $callCount++;
            return 'result';
        });

        $this->container->get('gc');
        $this->container->get('gc');
        $this->assertSame(1, $callCount);
    }
}
