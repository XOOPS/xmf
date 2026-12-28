<?php

declare(strict_types=1);

namespace Xmf\Test\Taxonomy;

use PHPUnit\Framework\TestCase;
use Xmf\Taxonomy\Event\TermAssigned;
use Xmf\Taxonomy\Event\TermUnassigned;
use Xmf\Taxonomy\TagModuleBridge;
use Xmf\Taxonomy\TaxonomyManager;

final class TagModuleBridgeTest extends TestCase
{
    public function testConstruction(): void
    {
        $bridge = new TagModuleBridge('xmfblog', 5);
        self::assertInstanceOf(TagModuleBridge::class, $bridge);
    }

    public function testConstructionWithTaxonomyManager(): void
    {
        $db = \XoopsSqliteDatabase::create();
        $tm = new TaxonomyManager($db);
        $bridge = new TagModuleBridge('xmfblog', 5, 0, $tm);
        self::assertInstanceOf(TagModuleBridge::class, $bridge);
    }

    public function testConstructionWithNullTaxonomyManager(): void
    {
        $bridge = new TagModuleBridge('xmfblog', 5, 0, null);
        self::assertInstanceOf(TagModuleBridge::class, $bridge);
    }

    public function testIsTagModuleInstalledReturnsFalseWithoutXoops(): void
    {
        // XOOPS_ROOT_PATH is not defined in test environment
        // (or points to a non-existent path)
        self::assertFalse(TagModuleBridge::isTagModuleInstalled());
    }

    public function testOnTermAssignedIgnoresOtherModules(): void
    {
        $bridge = new TagModuleBridge('xmfblog', 5);

        // Event from a different module — should be silently ignored
        $event = new TermAssigned(
            termId: 1,
            termName: 'PHP',
            taxonomyName: 'tags',
            itemType: 'other_post',
            itemId: 42,
            module: 'othermodule',
        );

        // Should not throw — just returns early
        $bridge->onTermAssigned($event);
        self::assertTrue(true); // No exception = pass
    }

    public function testOnTermAssignedIgnoresNonTagsTaxonomy(): void
    {
        $bridge = new TagModuleBridge('xmfblog', 5);

        $event = new TermAssigned(
            termId: 1,
            termName: 'Programming',
            taxonomyName: 'categories', // not 'tags'
            itemType: 'xmfblog_post',
            itemId: 42,
            module: 'xmfblog',
        );

        $bridge->onTermAssigned($event);
        self::assertTrue(true);
    }

    public function testOnTermUnassignedIgnoresOtherModules(): void
    {
        $bridge = new TagModuleBridge('xmfblog', 5);

        $event = new TermUnassigned(
            termId: 1,
            termName: 'PHP',
            taxonomyName: 'tags',
            itemType: 'other_post',
            itemId: 42,
            module: 'othermodule',
        );

        $bridge->onTermUnassigned($event);
        self::assertTrue(true);
    }

    public function testOnTermUnassignedIgnoresNonTagsTaxonomy(): void
    {
        $bridge = new TagModuleBridge('xmfblog', 5);

        $event = new TermUnassigned(
            termId: 1,
            termName: 'Programming',
            taxonomyName: 'categories',
            itemType: 'xmfblog_post',
            itemId: 42,
            module: 'xmfblog',
        );

        $bridge->onTermUnassigned($event);
        self::assertTrue(true);
    }

    public function testEventValuesAreAccessible(): void
    {
        $assigned = new TermAssigned(
            termId: 1,
            termName: 'PHP',
            taxonomyName: 'tags',
            itemType: 'xmfblog_post',
            itemId: 42,
            module: 'xmfblog',
        );

        self::assertSame(1, $assigned->termId);
        self::assertSame('PHP', $assigned->termName);
        self::assertSame('tags', $assigned->taxonomyName);
        self::assertSame('xmfblog_post', $assigned->itemType);
        self::assertSame(42, $assigned->itemId);
        self::assertSame('xmfblog', $assigned->module);

        $unassigned = new TermUnassigned(
            termId: 2,
            termName: 'XOOPS',
            taxonomyName: 'tags',
            itemType: 'xmfblog_post',
            itemId: 99,
            module: 'xmfblog',
        );

        self::assertSame(2, $unassigned->termId);
        self::assertSame('XOOPS', $unassigned->termName);
    }
}
