<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Hidden;
use Xmf\Form\FieldInterface;

final class HiddenTest extends TestCase
{
    public function testImplementsFieldInterface(): void
    {
        $field = new Hidden('post_id', '42');
        self::assertInstanceOf(FieldInterface::class, $field);
    }

    public function testGettersReturnCorrectValues(): void
    {
        $field = new Hidden('post_id', '42');

        self::assertSame('post_id', $field->getName());
        self::assertSame('', $field->getLabel());
        self::assertSame('hidden', $field->getType());
        self::assertFalse($field->isRequired());
        self::assertSame('42', $field->getDefault());
    }

    public function testDefaultValueIsEmptyString(): void
    {
        $field = new Hidden('token');
        self::assertSame('', $field->getDefault());
    }

    public function testToArrayStructure(): void
    {
        $field = new Hidden('post_id', '99');
        $arr = $field->toArray();

        self::assertSame('post_id', $arr['name']);
        self::assertSame('', $arr['label']);
        self::assertSame('hidden', $arr['type']);
        self::assertFalse($arr['required']);
        self::assertSame('99', $arr['default']);
    }
}
