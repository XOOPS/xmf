<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;

final class AccessorsTraitTest extends TestCase
{
    private function createObject(): \XoopsObject
    {
        return new class extends \XoopsObject {
            use \Xmf\Object\AccessorsTrait;

            public function __construct()
            {
                $this->initVar('date_created', XOBJ_DTYPE_INT, 0);
                $this->initVar('uid', XOBJ_DTYPE_INT, 0);
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
            }
        };
    }

    public function testGetTimestampFormatted(): void
    {
        $obj = $this->createObject();
        $obj->setVar('date_created', 1700000000);
        $result = $obj->getTimestampFormatted('date_created', 's');
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result);
    }

    public function testGetTimestampFormattedZero(): void
    {
        $obj = $this->createObject();
        $this->assertSame('', $obj->getTimestampFormatted('date_created'));
    }

    public function testGetUsernameFor(): void
    {
        $obj = $this->createObject();
        $obj->setVar('uid', 5);
        $name = $obj->getUsernameFor('uid');
        $this->assertSame('User_5', $name);
    }

    public function testGetUsernameForZero(): void
    {
        $obj = $this->createObject();
        $this->assertSame('', $obj->getUsernameFor('uid'));
    }

    public function testGetTruncated(): void
    {
        $obj = $this->createObject();
        $obj->setVar('title', 'This is a long title that should be truncated');
        $result = $obj->getTruncated('title', 20);
        $this->assertLessThanOrEqual(20, mb_strlen($result));
        $this->assertStringEndsWith('...', $result);
    }

    public function testGetTruncatedShort(): void
    {
        $obj = $this->createObject();
        $obj->setVar('title', 'Short');
        $result = $obj->getTruncated('title', 20);
        $this->assertSame('Short', $result);
    }
}
