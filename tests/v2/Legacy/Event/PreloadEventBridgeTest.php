<?php

declare(strict_types=1);

namespace Xmf\Test\Legacy\Event;

use PHPUnit\Framework\TestCase;
use Xmf\Event\DotEvent;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Legacy\Event\PreloadEventBridge;

final class PreloadEventBridgeTest extends TestCase
{
    public function testRegisterPreloadMapsMethodsToDotEvents(): void
    {
        $provider = new ListenerProvider();
        $bridge = new PreloadEventBridge($provider);

        $log = [];
        $preload = new class ($log) {
            /** @var string[] */
            private array $log;

            /** @param string[] $log */
            public function __construct(array &$log)
            {
                $this->log = &$log;
            }

            public function eventCoreHeaderStart(array $args = []): void
            {
                $this->log[] = 'header_start';
            }

            public function eventModuleInit(array $args = []): void
            {
                $this->log[] = 'module_init';
            }
        };

        $bridge->registerPreload($preload);

        $bus = new EventBus($provider);

        // Dispatch a DotEvent that matches the converted method name
        $bus->dispatch(new DotEvent('core.header.start'));
        $this->assertContains('header_start', $log);

        $bus->dispatch(new DotEvent('module.init'));
        $this->assertContains('module_init', $log);
    }
}
