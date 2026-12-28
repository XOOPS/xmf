<?php

declare(strict_types=1);

namespace Xmf\Test\Enum;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\ObjectStatus;

final class ObjectStatusTest extends TestCase
{
    public function testLabelForEachCase(): void
    {
        $this->assertSame('Draft', ObjectStatus::Draft->label());
        $this->assertSame('Published', ObjectStatus::Published->label());
        $this->assertSame('Pending', ObjectStatus::Pending->label());
        $this->assertSame('Rejected', ObjectStatus::Rejected->label());
        $this->assertSame('Archived', ObjectStatus::Archived->label());
    }

    public function testIsVisibleOnlyForPublished(): void
    {
        $this->assertTrue(ObjectStatus::Published->isVisible());
        $this->assertFalse(ObjectStatus::Draft->isVisible());
        $this->assertFalse(ObjectStatus::Pending->isVisible());
        $this->assertFalse(ObjectStatus::Rejected->isVisible());
        $this->assertFalse(ObjectStatus::Archived->isVisible());
    }
}
