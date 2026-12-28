<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Date;
use Xmf\Form\FieldInterface;

final class DateTest extends TestCase
{
    public function testImplementsFieldInterface(): void
    {
        $field = new Date('publish_date', 'Publish Date');
        self::assertInstanceOf(FieldInterface::class, $field);
    }

    public function testGettersReturnCorrectValues(): void
    {
        $ts = 1709683200;
        $field = new Date('publish_date', 'Publish Date', required: true, default: $ts);

        self::assertSame('publish_date', $field->getName());
        self::assertSame('Publish Date', $field->getLabel());
        self::assertSame('date', $field->getType());
        self::assertTrue($field->isRequired());
        self::assertSame($ts, $field->getDefault());
    }

    public function testDefaultIsZero(): void
    {
        $field = new Date('created', 'Created');
        self::assertSame(0, $field->getDefault());
    }

    public function testToArrayStructure(): void
    {
        $field = new Date('due', 'Due Date', default: 1000000);
        $arr = $field->toArray();

        self::assertSame('due', $arr['name']);
        self::assertSame('date', $arr['type']);
        self::assertSame(1000000, $arr['default']);
    }
}
