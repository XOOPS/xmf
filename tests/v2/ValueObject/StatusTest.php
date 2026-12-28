<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\ObjectStatus;
use Xmf\ValueObject\Status;

final class StatusTest extends TestCase
{
    public function testIs(): void
    {
        $status = new Status(ObjectStatus::Published);
        $this->assertTrue($status->is(ObjectStatus::Published));
        $this->assertFalse($status->is(ObjectStatus::Draft));
    }

    public function testLabelDelegatesToEnum(): void
    {
        $status = new Status(ObjectStatus::Published);
        $this->assertSame('Published', $status->label());
    }

    public function testLabelFallsBackToName(): void
    {
        // Use an enum without label() method
        $enum = \Xmf\Enum\SortOrder::Asc;
        $status = new Status($enum);
        $this->assertSame('Asc', $status->label());
    }

    public function testToString(): void
    {
        $status = new Status(ObjectStatus::Published);
        $this->assertSame('1', (string) $status);
    }

    public function testJsonSerialize(): void
    {
        $status = new Status(ObjectStatus::Draft);
        $this->assertSame(0, $status->jsonSerialize());
    }
}
