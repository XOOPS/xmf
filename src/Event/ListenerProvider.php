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

use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * Enhanced ListenerProvider — exact + wildcard matching, priority, chain breaking.
 *
 * @tier     core
 * @source   XoopsCube + ImpressCMS
 * @requires PHP 8.2+
 */
final class ListenerProvider implements ListenerProviderInterface
{
    /** @var array<string, list<array{callable, int}>> */
    private array $exact = [];
    /** @var array<string, list<array{callable, int}>> */
    private array $wildcard = [];

    public function addListener(string $eventClass, callable $listener, int $priority = 50, bool $wildcard = false): void
    {
        if ($wildcard) {
            $this->wildcard[$eventClass][] = [$listener, $priority];
        } else {
            $this->exact[$eventClass][] = [$listener, $priority];
        }
    }

    /** @return iterable<callable> */
    public function getListenersForEvent(object $event): iterable
    {
        $listeners = [];
        $eventClass = $event::class;

        if (isset($this->exact[$eventClass])) {
            foreach ($this->exact[$eventClass] as $entry) {
                $listeners[] = $entry;
            }
        }

        foreach ($this->wildcard as $class => $entries) {
            if ($event instanceof $class) {
                foreach ($entries as $entry) {
                    $listeners[] = $entry;
                }
            }
        }

        usort($listeners, static fn(array $a, array $b): int => $b[1] <=> $a[1]);

        foreach ($listeners as $entry) {
            yield $entry[0];
        }
    }
}
