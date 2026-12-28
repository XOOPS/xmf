<?php

declare(strict_types=1);

namespace Xmf\Test\Reflection;

use PHPUnit\Framework\TestCase;
use Xmf\Reflection\FieldDefinitionReader;

final class FieldDefinitionReaderTest extends TestCase
{
    public function testReadFromObject(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT, 0);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, '');

        $reader = new FieldDefinitionReader();
        $defs = $reader->readFromObject($obj);

        $this->assertArrayHasKey('id', $defs);
        $this->assertArrayHasKey('title', $defs);
        $this->assertSame(XOBJ_DTYPE_INT, $defs['id']['data_type']);
        $this->assertSame(XOBJ_DTYPE_TXTBOX, $defs['title']['data_type']);
    }

    public function testGetFieldTypes(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT, 0);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, '');

        $reader = new FieldDefinitionReader();
        $types = $reader->getFieldTypes($obj);

        $this->assertSame(XOBJ_DTYPE_INT, $types['id']);
        $this->assertSame(XOBJ_DTYPE_TXTBOX, $types['title']);
    }
}
