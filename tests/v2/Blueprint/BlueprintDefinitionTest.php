<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use PHPUnit\Framework\TestCase;
use Xmf\Blueprint\BlueprintDefinition;

final class BlueprintDefinitionTest extends TestCase
{
    public function testConstructorSetsProperties(): void
    {
        $def = new BlueprintDefinition(
            moduleDirname: 'myblog',
            moduleDisplayName: 'My Blog',
            moduleDescription: 'A blog module',
            version: '2.0.0',
        );

        self::assertSame('myblog', $def->moduleDirname);
        self::assertSame('My Blog', $def->moduleDisplayName);
        self::assertSame('A blog module', $def->moduleDescription);
        self::assertSame('2.0.0', $def->version);
    }

    public function testDefaultValues(): void
    {
        $def = new BlueprintDefinition('testmod');

        self::assertSame('', $def->moduleDisplayName);
        self::assertSame('', $def->moduleDescription);
        self::assertSame('1.0.0', $def->version);
    }

    public function testAddAndGetEntity(): void
    {
        $def = new BlueprintDefinition('blog');

        $fields = [
            ['name' => 'post_id', 'type' => 'INT'],
            ['name' => 'title', 'type' => 'TXTBOX', 'required' => true],
        ];

        $def->addEntity('post', $fields);

        self::assertTrue($def->hasEntity('post'));
        self::assertSame($fields, $def->getFields('post'));
    }

    public function testEntityNameNormalized(): void
    {
        $def = new BlueprintDefinition('blog');
        $def->addEntity('Post', [['name' => 'id', 'type' => 'INT']]);

        self::assertTrue($def->hasEntity('post'));
        self::assertTrue($def->hasEntity('Post'));
    }

    public function testGetEntityNames(): void
    {
        $def = new BlueprintDefinition('shop');
        $def->addEntity('product', []);
        $def->addEntity('category', []);

        self::assertSame(['product', 'category'], $def->getEntityNames());
    }

    public function testHasEntityReturnsFalse(): void
    {
        $def = new BlueprintDefinition('blog');
        self::assertFalse($def->hasEntity('nonexistent'));
    }

    public function testGetFieldsReturnsEmptyForUnknown(): void
    {
        $def = new BlueprintDefinition('blog');
        self::assertSame([], $def->getFields('nonexistent'));
    }

    public function testAddAndGetTraits(): void
    {
        $def = new BlueprintDefinition('blog');
        $def->addEntity('post', []);
        $def->addTraits('post', ['Xmf\Object\SeoFieldsTrait', 'Xmf\Object\AuditTrailTrait']);

        self::assertSame(
            ['Xmf\Object\SeoFieldsTrait', 'Xmf\Object\AuditTrailTrait'],
            $def->getTraits('post'),
        );
    }

    public function testGetTraitsReturnsEmptyForUnknown(): void
    {
        $def = new BlueprintDefinition('blog');
        self::assertSame([], $def->getTraits('nonexistent'));
    }

    public function testSetAndGetTableName(): void
    {
        $def = new BlueprintDefinition('blog');
        $def->addEntity('post', []);
        $def->setTableName('post', 'custom_posts_table');

        self::assertSame('custom_posts_table', $def->getTableName('post'));
    }

    public function testGetTableNameReturnsNullWhenNotSet(): void
    {
        $def = new BlueprintDefinition('blog');
        self::assertNull($def->getTableName('post'));
    }
}
