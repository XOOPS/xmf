<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Formatter;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Formatter\CallableFormatter;
use Xmf\Presentation\FormatterInterface;

final class CallableFormatterTest extends TestCase
{
    public function testImplementsFormatterInterface(): void
    {
        $fmt = new CallableFormatter(fn(mixed $v, array $r): string => (string) $v);
        self::assertInstanceOf(FormatterInterface::class, $fmt);
    }

    public function testCallsProvidedCallable(): void
    {
        $fmt = new CallableFormatter(fn(mixed $value, array $row): string => strtoupper((string) $value));

        self::assertSame('HELLO', $fmt->format('hello')->text);
    }

    public function testCallableReceivesRowContext(): void
    {
        $fmt = new CallableFormatter(
            fn(mixed $value, array $row): string => (string) $value . ' (' . ($row['extra'] ?? '') . ')',
        );

        self::assertSame('test (info)', $fmt->format('test', ['extra' => 'info'])->text);
    }
}
