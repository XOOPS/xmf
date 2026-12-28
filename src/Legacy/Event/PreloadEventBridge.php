<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Legacy\Event;

use Xmf\Event\{DotEvent, ListenerProvider};

/**
 * Bridges legacy preload methods to the modern ListenerProvider.
 *
 * @tier       api
 * @source     XOOPS 2.6.0
 * @requires   PHP 8.2+
 * @deprecated Use attribute-based registration for new code.
 */
class PreloadEventBridge
{
    public function __construct(private readonly ListenerProvider $provider)
    {
    }
    public function registerPreload(object $preloadInstance): void
    {
        $ref = new \ReflectionObject($preloadInstance);
        foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            if (str_starts_with($name, 'event')) {
                // Convert eventMethodName to dot.notation: eventCoreHeaderStart → core.header.start
                $eventPart = substr($name, 5); // remove 'event'
                $dotName = strtolower(preg_replace('/([A-Z])/', '.$1', $eventPart) ?? $eventPart);
                $dotName = ltrim($dotName, '.');

                $this->provider->addListener(
                    DotEvent::class,
                    static function (DotEvent $event) use ($preloadInstance, $name, $dotName): void {
                        if ($event->name === $dotName) {
                            $preloadInstance->{$name}($event->args);
                        }
                    },
                );
            }
        }
    }
}
