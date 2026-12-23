<?php

declare(strict_types=1);

namespace Xmf\Tests\XoopsStubs\Versioning;

use PHPUnit\Framework\TestCase;
use Xmf\Versioning\VersionDiff;
use Xmf\Versioning\VersionSnapshot;

final class VersionDiffTest extends TestCase
{
    public function testFromSnapshotsDetectsChanges(): void
    {
        $from = new VersionSnapshot(1, 'Article', 1, 1, 'v1', ['title' => 'Old', 'body' => 'Same'], 0, 1000);
        $to = new VersionSnapshot(2, 'Article', 1, 2, 'v2', ['title' => 'New', 'body' => 'Same'], 0, 2000);

        $diff = VersionDiff::fromSnapshots($from, $to);

        $this->assertSame(1, $diff->fromVersion);
        $this->assertSame(2, $diff->toVersion);
        $this->assertTrue($diff->hasChanges());
        $this->assertSame(['title'], $diff->changedFields());
        $this->assertSame('Old', $diff->changes['title']['old']);
        $this->assertSame('New', $diff->changes['title']['new']);
    }

    public function testFromSnapshotsIdenticalData(): void
    {
        $data = ['title' => 'Same', 'body' => 'Same'];
        $from = new VersionSnapshot(1, 'Article', 1, 1, 'v1', $data, 0, 1000);
        $to = new VersionSnapshot(2, 'Article', 1, 2, 'v2', $data, 0, 2000);

        $diff = VersionDiff::fromSnapshots($from, $to);

        $this->assertFalse($diff->hasChanges());
        $this->assertSame([], $diff->changedFields());
    }

    public function testFromSnapshotsNewFieldAdded(): void
    {
        $from = new VersionSnapshot(1, 'Article', 1, 1, '', ['title' => 'A'], 0, 1000);
        $to = new VersionSnapshot(2, 'Article', 1, 2, '', ['title' => 'A', 'summary' => 'New'], 0, 2000);

        $diff = VersionDiff::fromSnapshots($from, $to);

        $this->assertTrue($diff->hasChanges());
        $this->assertSame(['summary'], $diff->changedFields());
        $this->assertNull($diff->changes['summary']['old']);
        $this->assertSame('New', $diff->changes['summary']['new']);
    }

    public function testFromSnapshotsFieldRemoved(): void
    {
        $from = new VersionSnapshot(1, 'Article', 1, 1, '', ['title' => 'A', 'summary' => 'Old'], 0, 1000);
        $to = new VersionSnapshot(2, 'Article', 1, 2, '', ['title' => 'A'], 0, 2000);

        $diff = VersionDiff::fromSnapshots($from, $to);

        $this->assertTrue($diff->hasChanges());
        $this->assertSame(['summary'], $diff->changedFields());
        $this->assertSame('Old', $diff->changes['summary']['old']);
        $this->assertNull($diff->changes['summary']['new']);
    }

    public function testMultipleChanges(): void
    {
        $from = new VersionSnapshot(1, 'Article', 1, 1, '', ['a' => 1, 'b' => 2, 'c' => 3], 0, 1000);
        $to = new VersionSnapshot(2, 'Article', 1, 2, '', ['a' => 10, 'b' => 2, 'c' => 30], 0, 2000);

        $diff = VersionDiff::fromSnapshots($from, $to);

        $this->assertCount(2, $diff->changes);
        $this->assertArrayHasKey('a', $diff->changes);
        $this->assertArrayHasKey('c', $diff->changes);
        $this->assertArrayNotHasKey('b', $diff->changes);
    }
}
