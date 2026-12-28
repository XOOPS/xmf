<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\DataType;

final class XmfObjectTraitTest extends TestCase
{
    private function createObject(): \XoopsObject
    {
        return new class extends \XoopsObject {
            use \Xmf\Object\XmfObjectTrait;

            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, 'hello');
                $this->initVar('count', XOBJ_DTYPE_INT, 42);
            }
        };
    }

    public function testGetTypedVarInt(): void
    {
        $obj = $this->createObject();
        $result = $obj->getTypedVar('count', DataType::Integer);
        $this->assertSame(42, $result);
    }

    public function testGetTypedVarString(): void
    {
        $obj = $this->createObject();
        $result = $obj->getTypedVar('title', DataType::TxtBox);
        $this->assertSame('hello', $result);
    }

    public function testIsNewDelegates(): void
    {
        $obj = $this->createObject();
        $this->assertTrue($obj->isNew());
        $obj->unsetNew();
        $this->assertFalse($obj->isNew());
    }
}
