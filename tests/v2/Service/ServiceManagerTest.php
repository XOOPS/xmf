<?php

declare(strict_types=1);

namespace Xmf\Test\Service;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\ServiceMode;
use Xmf\Service\NullServiceProvider;
use Xmf\Service\ServiceManager;

final class ServiceManagerTest extends TestCase
{
    public function testRegisterAndGetProvider(): void
    {
        $manager = new ServiceManager();
        $provider = new \stdClass();
        $manager->registerProvider('auth', $provider);
        $this->assertSame($provider, $manager->getProvider('auth'));
    }

    public function testGetProviderReturnsNullProvider(): void
    {
        $manager = new ServiceManager();
        $this->assertInstanceOf(NullServiceProvider::class, $manager->getProvider('nonexistent'));
    }

    public function testPriorityOrdering(): void
    {
        $manager = new ServiceManager();
        $low = new \stdClass();
        $low->name = 'low';
        $high = new \stdClass();
        $high->name = 'high';

        $manager->registerProvider('auth', $low, 10);
        $manager->registerProvider('auth', $high, 100);

        $result = $manager->getProvider('auth');
        $this->assertSame('high', $result->name);
    }

    public function testSetMode(): void
    {
        $manager = new ServiceManager();
        $manager->setMode('auth', ServiceMode::Exclusive);
        // No exception = success
        $this->assertTrue(true);
    }
}
