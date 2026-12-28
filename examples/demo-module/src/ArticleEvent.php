<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Event\EventInterface;

/**
 * Domain event dispatched when an article is created, updated, or deleted.
 *
 * Demonstrates: EventInterface, readonly class, domain events.
 */
readonly class ArticleEvent implements EventInterface
{
    /**
     * @param string     $action    One of 'created', 'updated', 'deleted'
     * @param int        $articleId The article's primary key
     * @param array|null $diff      Changed fields (from ChangeTrackingTrait::getDiff)
     */
    public function __construct(
        public string $action,
        public int $articleId,
        public ?array $diff = null,
    ) {
    }
}
