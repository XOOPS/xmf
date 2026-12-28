<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Email;
use Xmf\Form\FieldInterface;

final class EmailTest extends TestCase
{
    public function testImplementsFieldInterface(): void
    {
        $field = new Email('email', 'Email');
        self::assertInstanceOf(FieldInterface::class, $field);
    }

    public function testGettersReturnCorrectValues(): void
    {
        $field = new Email('email', 'Email Address', required: true, default: 'test@example.com', placeholder: 'you@example.com');

        self::assertSame('email', $field->getName());
        self::assertSame('Email Address', $field->getLabel());
        self::assertSame('email', $field->getType());
        self::assertTrue($field->isRequired());
        self::assertSame('test@example.com', $field->getDefault());
        self::assertSame('you@example.com', $field->getPlaceholder());
        self::assertSame(255, $field->getMaxLength());
    }

    public function testToArrayStructure(): void
    {
        $field = new Email('contact', 'Contact Email');
        $arr = $field->toArray();

        self::assertSame('contact', $arr['name']);
        self::assertSame('email', $arr['type']);
        self::assertArrayHasKey('placeholder', $arr);
        self::assertArrayHasKey('maxLength', $arr);
    }
}
