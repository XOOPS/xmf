<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\Email;

final class EmailTest extends TestCase
{
    public function testValidEmail(): void
    {
        $email = new Email('user@example.com');
        $this->assertSame('user@example.com', $email->address);
    }

    public function testInvalidEmailThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Email('not-an-email');
    }

    public function testDomain(): void
    {
        $email = new Email('user@example.com');
        $this->assertSame('example.com', $email->domain());
    }

    public function testToString(): void
    {
        $email = new Email('user@example.com');
        $this->assertSame('user@example.com', (string) $email);
    }

    public function testJsonSerialize(): void
    {
        $email = new Email('user@example.com');
        $this->assertSame('"user@example.com"', json_encode($email));
    }
}
