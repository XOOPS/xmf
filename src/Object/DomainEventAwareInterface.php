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
 * Contract for Data Objects that record domain events during mutations.
 *
 * Events are RECORDED by the Data Object but DISPATCHED by the Mapper
 * (Handler/Repository) after persistence succeeds. This preserves the
 * Data Mapper separation: the entity knows about domain events but
 * knows nothing about databases or dispatch infrastructure.
 *
 * Usage: Apply DomainEventTrait to a XoopsObject descendant, then
 * declare `implements DomainEventAwareInterface` on the class.
 *
 * ```php
 * class Article extends \XoopsObject implements DomainEventAwareInterface
 * {
 *     use DomainEventTrait;
 *
 *     public function publish(): void
 *     {
 *         $this->setVar('status', 'published');
 *         $this->recordEvent(new ArticlePublished($this->getVar('id')));
 *     }
 * }
 * ```
 *
 * The Repository::save() method checks `$entity instanceof DomainEventAwareInterface`
 * and flushes events through EventBus after the Handler completes persistence.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
interface DomainEventAwareInterface
{
    /**
     * Record a domain event to be dispatched after persistence.
     *
     * Called by the Data Object during domain mutations (e.g., publish, approve).
     * The event is stored in memory until the Mapper flushes it.
     */
    public function recordEvent(object $event): void;

    /**
     * Release and clear all recorded domain events.
     *
     * Called by the Mapper (Repository/Handler) AFTER successful persistence.
     * Returns the events and clears the internal buffer, ensuring each event
     * is dispatched exactly once.
     *
     * @return object[]
     */
    public function releaseEvents(): array;

    /**
     * Discard all recorded domain events without dispatching.
     *
     * Used when persistence fails or the entity is discarded.
     */
    public function clearEvents(): void;
}
