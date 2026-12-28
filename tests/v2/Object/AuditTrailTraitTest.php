<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\RowStatus;

final class AuditTrailTraitTest extends TestCase
{
    private function createObject(): \XoopsObject
    {
        return new class extends \XoopsObject {
            use \Xmf\Object\AuditTrailTrait;

            public function __construct()
            {
                $this->initVar('row_flag', XOBJ_DTYPE_TXTBOX, RowStatus::Active->value);
                $this->initVar('row_uid', XOBJ_DTYPE_INT, 0);
                $this->initVar('row_dt', XOBJ_DTYPE_INT, 0);
            }

            protected function initAuditFields(): void
            {
                $this->initVar('row_flag', XOBJ_DTYPE_TXTBOX, RowStatus::Active->value);
                $this->initVar('row_uid', XOBJ_DTYPE_INT, 0);
                $this->initVar('row_dt', XOBJ_DTYPE_INT, 0);
            }
        };
    }

    public function testIsActiveByDefault(): void
    {
        $obj = $this->createObject();
        $this->assertTrue($obj->isActive());
    }

    public function testMarkDefunct(): void
    {
        $obj = $this->createObject();
        $obj->markDefunct();
        $this->assertFalse($obj->isActive());
        $this->assertSame(RowStatus::Defunct->value, $obj->getVar('row_flag'));
    }
}
