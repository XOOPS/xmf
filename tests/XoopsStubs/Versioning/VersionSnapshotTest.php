<?php

declare(strict_types=1);

namespace Xmf\Tests\XoopsStubs\Versioning;

use PHPUnit\Framework\TestCase;
use Xmf\Versioning\VersionSnapshot;

final class VersionSnapshotTest extends TestCase
{
    public function testConstruction(): void
    {
        $snapshot = new VersionSnapshot(
            id: 1,
            entityType: 'Article',
            entityId: 42,
            versionNumber: 3,
            label: 'v3.0',
            data: ['title' => 'Hello', 'body' => 'World'],
            createdBy: 5,
            createdAt: 1700000000,
        );

        $this->assertSame(1, $snapshot->id);
        $this->assertSame('Article', $snapshot->entityType);
        $this->assertSame(42, $snapshot->entityId);
        $this->assertSame(3, $snapshot->versionNumber);
        $this->assertSame('v3.0', $snapshot->label);
        $this->assertSame(['title' => 'Hello', 'body' => 'World'], $snapshot->data);
        $this->assertSame(5, $snapshot->createdBy);
        $this->assertSame(1700000000, $snapshot->createdAt);
    }

    public function testJsonSerialize(): void
    {
        $snapshot = new VersionSnapshot(
            id: 1,
            entityType: 'Article',
            entityId: 42,
            versionNumber: 1,
            label: '',
            data: ['title' => 'Test'],
            createdBy: 0,
            createdAt: 1700000000,
        );

        $json = json_encode($snapshot, JSON_THROW_ON_ERROR);
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(1, $decoded['id']);
        $this->assertSame('Article', $decoded['entityType']);
        $this->assertSame(42, $decoded['entityId']);
        $this->assertSame(1, $decoded['versionNumber']);
        $this->assertSame(['title' => 'Test'], $decoded['data']);
    }
}
