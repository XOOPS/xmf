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

namespace Xmf\Event;

use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * PSR-14 compatible event dispatcher.
 *
 * @tier     core
 * @source   SmartObject
 * @requires PHP 8.2+
 */
readonly class EventBus implements EventDispatcherInterface
{
    public function __construct(private ListenerProvider $provider)
    {
    }
    public function dispatch(object $event): object
    {
        foreach ($this->provider->getListenersForEvent($event) as $listener) {
            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                break;
            }
            $listener($event);
        }

        return $event;
    }
}
