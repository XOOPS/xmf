<?php

declare(strict_types=1);

namespace Xmf\Test\Versioning;

use PHPUnit\Framework\TestCase;
use Xmf\Versioning\Event\VersionCreated;
use Xmf\Versioning\Event\VersionPruned;
use Xmf\Versioning\Event\VersionRestored;

final class EventTest extends TestCase
{
    public function testVersionCreatedProperties(): void
    {
        $event = new VersionCreated(
            entityType: 'Article',
            entityId: 1,
            versionNumber: 3,
            label: 'v3',
        );

        $this->assertSame('Article', $event->entityType);
        $this->assertSame(1, $event->entityId);
        $this->assertSame(3, $event->versionNumber);
        $this->assertSame('v3', $event->label);
    }

    public function testVersionRestoredProperties(): void
    {
        $event = new VersionRestored(
            entityType: 'Article',
            entityId: 1,
            fromVersion: 2,
            toVersion: 5,
        );

        $this->assertSame('Article', $event->entityType);
        $this->assertSame(1, $event->entityId);
        $this->assertSame(2, $event->fromVersion);
        $this->assertSame(5, $event->toVersion);
    }

    public function testVersionPrunedProperties(): void
    {
        $event = new VersionPruned(
            entityType: 'Article',
            entityId: 1,
            prunedCount: 5,
            keptCount: 10,
        );

        $this->assertSame('Article', $event->entityType);
        $this->assertSame(1, $event->entityId);
        $this->assertSame(5, $event->prunedCount);
        $this->assertSame(10, $event->keptCount);
    }
}
