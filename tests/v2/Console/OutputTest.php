<?php

declare(strict_types=1);

namespace Xmf\Test\Console;

use PHPUnit\Framework\TestCase;
use Xmf\Console\Output;

final class OutputTest extends TestCase
{
    public function testWrite(): void
    {
        $output = new Output();
        $output->write('hello');
        $output->write(' world');

        self::assertSame('hello world', $output->getBuffer());
    }

    public function testWriteln(): void
    {
        $output = new Output();
        $output->writeln('line1');
        $output->writeln('line2');

        self::assertSame("line1\nline2\n", $output->getBuffer());
    }

    public function testWritelnEmpty(): void
    {
        $output = new Output();
        $output->writeln();

        self::assertSame("\n", $output->getBuffer());
    }

    public function testError(): void
    {
        $output = new Output();
        $output->error('bad thing');

        self::assertSame("[ERROR] bad thing\n", $output->getErrorBuffer());
        self::assertSame('', $output->getBuffer());
    }

    public function testSuccess(): void
    {
        $output = new Output();
        $output->success('done');

        self::assertSame("[OK] done\n", $output->getBuffer());
    }

    public function testWarning(): void
    {
        $output = new Output();
        $output->warning('careful');

        self::assertSame("[WARNING] careful\n", $output->getBuffer());
    }

    public function testTable(): void
    {
        $output = new Output();
        $output->table(
            ['Name', 'Status'],
            [
                ['task1', 'OK'],
                ['longtask', 'FAIL'],
            ],
        );

        $buffer = $output->getBuffer();
        self::assertStringContainsString('Name', $buffer);
        self::assertStringContainsString('Status', $buffer);
        self::assertStringContainsString('task1', $buffer);
        self::assertStringContainsString('longtask', $buffer);
        self::assertStringContainsString('+', $buffer);
        self::assertStringContainsString('|', $buffer);
    }

    public function testTableEmptyRows(): void
    {
        $output = new Output();
        $output->table(['Col'], []);

        $buffer = $output->getBuffer();
        self::assertStringContainsString('Col', $buffer);
    }
}
