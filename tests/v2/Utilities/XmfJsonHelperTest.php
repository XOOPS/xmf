<?php

declare(strict_types=1);

namespace Xmf\Test\Utilities;

use PHPUnit\Framework\TestCase;
use Xmf\Utilities\XmfJsonHelper;

final class XmfJsonHelperTest extends TestCase
{
    public function testEncode(): void
    {
        $this->assertSame('{"a":1}', XmfJsonHelper::encode(['a' => 1]));
    }

    public function testEncodeWithFlags(): void
    {
        $result = XmfJsonHelper::encode(['a' => 1], JSON_PRETTY_PRINT);
        $this->assertStringContainsString("\n", $result);
    }

    public function testEncodeThrowsOnError(): void
    {
        $this->expectException(\JsonException::class);
        XmfJsonHelper::encode(fopen('php://memory', 'r'));
    }

    public function testDecode(): void
    {
        $result = XmfJsonHelper::decode('{"a":1}');
        $this->assertSame(['a' => 1], $result);
    }

    public function testDecodeAsObject(): void
    {
        $result = XmfJsonHelper::decode('{"a":1}', false);
        $this->assertIsObject($result);
        $this->assertSame(1, $result->a);
    }

    public function testDecodeThrowsOnInvalid(): void
    {
        $this->expectException(\JsonException::class);
        XmfJsonHelper::decode('{invalid}');
    }

    public function testIsValid(): void
    {
        $this->assertTrue(XmfJsonHelper::isValid('{"a":1}'));
        $this->assertTrue(XmfJsonHelper::isValid('[]'));
        $this->assertTrue(XmfJsonHelper::isValid('"hello"'));
        $this->assertFalse(XmfJsonHelper::isValid('{invalid}'));
        $this->assertFalse(XmfJsonHelper::isValid(''));
    }
}
