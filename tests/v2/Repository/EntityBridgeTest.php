<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Attribute\Column;
use Xmf\Attribute\Table;
use Xmf\Repository\EntityBridge;
use Xmf\Repository\EntityMetadata;

#[Table('bridge_items')]
class BridgeEntity
{
    use EntityBridge;

    #[Column('item_id', primaryKey: true, autoIncrement: true)]
    public private(set) int $id = 0;

    #[Column('title')]
    public string $title = '';

    #[Column('body')]
    public string $body = '';

    #[Column('weight')]
    public int $weight = 0;
}

/**
 * Tests for the EntityBridge trait.
 */
final class EntityBridgeTest extends TestCase
{
    protected function setUp(): void
    {
        EntityMetadata::resetCache();
    }

    public function testGetVarRaw(): void
    {
        $entity = new BridgeEntity();
        $entity->title = 'Hello <World>';
        $entity->weight = 42;

        $this->assertSame('Hello <World>', $entity->getVar('title'));
        $this->assertSame('Hello <World>', $entity->getVar('title', 'n'));
        $this->assertSame(42, $entity->getVar('weight'));
    }

    public function testGetVarHtmlSafe(): void
    {
        $entity = new BridgeEntity();
        $entity->title = 'Hello <World>';

        $this->assertSame('Hello &lt;World&gt;', $entity->getVar('title', 's'));
        $this->assertSame('Hello &lt;World&gt;', $entity->getVar('title', 'e'));
    }

    public function testGetVarFormatDoesNotAffectNonString(): void
    {
        $entity = new BridgeEntity();
        $entity->weight = 42;

        // Integer values pass through unchanged for 's' and 'e' formats
        $this->assertSame(42, $entity->getVar('weight', 's'));
    }

    public function testGetVarNonexistentReturnsNull(): void
    {
        $entity = new BridgeEntity();
        $this->assertNull($entity->getVar('nonexistent'));
    }

    public function testSetVar(): void
    {
        $entity = new BridgeEntity();

        $entity->setVar('title', 'New Title');
        $this->assertSame('New Title', $entity->title);

        $entity->setVar('weight', 99);
        $this->assertSame(99, $entity->weight);
    }

    public function testSetVarCastsType(): void
    {
        $entity = new BridgeEntity();

        // String '7' should be cast to int
        $entity->setVar('weight', '7');
        $this->assertSame(7, $entity->weight);
    }

    public function testSetVarIgnoresNonexistent(): void
    {
        $entity = new BridgeEntity();
        // Should not throw
        $entity->setVar('nonexistent', 'value');
        $this->assertTrue(true);
    }

    public function testSetVarThirdParamIgnored(): void
    {
        $entity = new BridgeEntity();
        // Third param ($not_gpc) is for XoopsObject compat — should be ignored
        $entity->setVar('title', 'Test', true);
        $this->assertSame('Test', $entity->title);
    }

    public function testIsNewWhenIdIsZero(): void
    {
        $entity = new BridgeEntity();
        $this->assertTrue($entity->isNew());
    }

    public function testIsNewWhenIdIsNonZero(): void
    {
        $entity = new BridgeEntity();
        // Use reflection to set the private(set) id
        $ref = new \ReflectionProperty($entity, 'id');
        $ref->setValue($entity, 42);

        $this->assertFalse($entity->isNew());
    }

    public function testGetVars(): void
    {
        $entity = new BridgeEntity();
        $entity->title = 'Test';
        $entity->body = 'Body text';
        $entity->weight = 5;

        $vars = $entity->getVars();

        $this->assertSame(0, $vars['item_id']);
        $this->assertSame('Test', $vars['title']);
        $this->assertSame('Body text', $vars['body']);
        $this->assertSame(5, $vars['weight']);
        $this->assertCount(4, $vars);
    }

    public function testCleanVarsEqualsGetVars(): void
    {
        $entity = new BridgeEntity();
        $entity->title = 'Test';

        $this->assertSame($entity->getVars(), $entity->cleanVars());
    }
}
