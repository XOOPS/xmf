<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Password;
use Xmf\Form\FieldInterface;

final class PasswordTest extends TestCase
{
    public function testImplementsFieldInterface(): void
    {
        $field = new Password('password', 'Password');
        self::assertInstanceOf(FieldInterface::class, $field);
    }

    public function testGettersReturnCorrectValues(): void
    {
        $field = new Password('password', 'Password', required: true, maxLength: 128);

        self::assertSame('password', $field->getName());
        self::assertSame('Password', $field->getLabel());
        self::assertSame('password', $field->getType());
        self::assertTrue($field->isRequired());
        self::assertSame('', $field->getDefault());
        self::assertSame(128, $field->getMaxLength());
    }

    public function testDefaultIsAlwaysEmptyString(): void
    {
        $field = new Password('pw', 'PW');
        self::assertSame('', $field->getDefault());
    }

    public function testToArrayNeverExposesPassword(): void
    {
        $field = new Password('password', 'Password');
        $arr = $field->toArray();

        self::assertSame('password', $arr['type']);
        self::assertSame('', $arr['default']);
    }
}
