<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;

final class JsonFieldsTraitTest extends TestCase
{
    private function createObject(): \XoopsObject
    {
        return new class extends \XoopsObject {
            use \Xmf\Object\JsonFieldsTrait;

            public function __construct()
            {
                $this->initVar('metadata', XOBJ_DTYPE_OTHER, '');
            }
        };
    }

    public function testGetJsonFieldFromString(): void
    {
        $obj = $this->createObject();
        $obj->setVar('metadata', '{"key":"value"}');
        $this->assertSame(['key' => 'value'], $obj->getJsonField('metadata'));
    }

    public function testGetJsonFieldFromArray(): void
    {
        $obj = $this->createObject();
        $obj->setVar('metadata', ['key' => 'value']);
        $this->assertSame(['key' => 'value'], $obj->getJsonField('metadata'));
    }

    public function testGetJsonFieldEmpty(): void
    {
        $obj = $this->createObject();
        $this->assertSame([], $obj->getJsonField('metadata'));
    }

    public function testGetJsonFieldInvalid(): void
    {
        $obj = $this->createObject();
        $obj->setVar('metadata', '{invalid}');
        $this->assertSame([], $obj->getJsonField('metadata'));
    }

    public function testSetJsonField(): void
    {
        $obj = $this->createObject();
        $obj->setJsonField('metadata', ['a' => 1]);
        $this->assertSame(['a' => 1], $obj->getJsonField('metadata'));
    }

    public function testMergeJsonField(): void
    {
        $obj = $this->createObject();
        $obj->setJsonField('metadata', ['a' => 1]);
        $obj->mergeJsonField('metadata', ['b' => 2]);
        $result = $obj->getJsonField('metadata');
        $this->assertSame(1, $result['a']);
        $this->assertSame(2, $result['b']);
    }
}
