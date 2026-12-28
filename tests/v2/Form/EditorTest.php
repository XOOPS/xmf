<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Editor;
use Xmf\Form\FieldInterface;

final class EditorTest extends TestCase
{
    public function testImplementsFieldInterface(): void
    {
        $field = new Editor('body', 'Content');
        self::assertInstanceOf(FieldInterface::class, $field);
    }

    public function testGettersReturnCorrectValues(): void
    {
        $field = new Editor('body', 'Content', required: true, default: '<p>Hello</p>', rows: 15);

        self::assertSame('body', $field->getName());
        self::assertSame('Content', $field->getLabel());
        self::assertSame('editor', $field->getType());
        self::assertTrue($field->isRequired());
        self::assertSame('<p>Hello</p>', $field->getDefault());
        self::assertSame(15, $field->getRows());
    }

    public function testDefaultRows(): void
    {
        $field = new Editor('body', 'Content');
        self::assertSame(10, $field->getRows());
    }

    public function testToArrayStructure(): void
    {
        $field = new Editor('body', 'Body', rows: 20);
        $arr = $field->toArray();

        self::assertSame('body', $arr['name']);
        self::assertSame('editor', $arr['type']);
        self::assertSame(20, $arr['rows']);
    }
}
