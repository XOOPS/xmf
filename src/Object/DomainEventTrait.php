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

namespace Xmf\Object;

/**
 * Default implementation of DomainEventAwareInterface.
 *
 * Records domain events during Data Object mutations. Events are held
 * in memory until the Mapper (Handler/Repository) flushes them after
 * successful persistence.
 *
 * Usage:
 *   class Article extends \XoopsObject implements DomainEventAwareInterface
 *   {
 *       use DomainEventTrait;
 *
 *       public function publish(): void
 *       {
 *           $this->setVar('status', 'published');
 *           $this->recordEvent(new ArticlePublished($this->getVar('id')));
 *       }
 *   }
 *
 * @tier     core
 * @requires PHP 8.1+
 */
trait DomainEventTrait
{
    /** @var object[] */
    private array $domainEvents = [];

    public function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    /** @return object[] */
    public function releaseEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    public function clearEvents(): void
    {
        $this->domainEvents = [];
    }
}
