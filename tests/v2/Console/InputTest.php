<?php

declare(strict_types=1);

namespace Xmf\Test\Console;

use PHPUnit\Framework\TestCase;
use Xmf\Console\Input;

final class InputTest extends TestCase
{
    public function testFromArgvParsesCommand(): void
    {
        $input = Input::fromArgv(['bin/console', 'scheduler:run']);
        self::assertSame('scheduler:run', $input->getCommand());
    }

    public function testFromArgvParsesLongOptions(): void
    {
        $input = Input::fromArgv(['bin/console', 'cmd', '--limit=10', '--force']);

        self::assertSame('10', $input->getOption('limit'));
        self::assertSame('true', $input->getOption('force'));
        self::assertTrue($input->hasOption('limit'));
        self::assertTrue($input->hasOption('force'));
    }

    public function testFromArgvParsesShortFlags(): void
    {
        $input = Input::fromArgv(['bin/console', 'cmd', '-v', '-f']);

        self::assertSame('true', $input->getOption('v'));
        self::assertSame('true', $input->getOption('f'));
    }

    public function testFromArgvParsesPositionalArguments(): void
    {
        $input = Input::fromArgv(['bin/console', 'greet', 'Alice', 'Bob']);

        self::assertSame('greet', $input->getCommand());
        self::assertSame('Alice', $input->getArgument(0));
        self::assertSame('Bob', $input->getArgument(1));
        self::assertNull($input->getArgument(2));
    }

    public function testGetArguments(): void
    {
        $input = Input::fromArgv(['bin/console', 'cmd', 'a', 'b']);

        self::assertSame(['a', 'b'], $input->getArguments());
    }

    public function testEmptyArgv(): void
    {
        $input = Input::fromArgv([]);

        self::assertSame('', $input->getCommand());
        self::assertSame([], $input->getArguments());
        self::assertSame([], $input->getOptions());
    }

    public function testGetOptionDefault(): void
    {
        $input = Input::fromArgv(['bin/console', 'cmd']);

        self::assertNull($input->getOption('missing'));
        self::assertSame('fallback', $input->getOption('missing', 'fallback'));
    }

    public function testHasOptionFalse(): void
    {
        $input = Input::fromArgv(['bin/console', 'cmd']);

        self::assertFalse($input->hasOption('nope'));
    }

    public function testConstructorDirectly(): void
    {
        $input = new Input(['cmd', 'arg1'], ['key' => 'val']);

        self::assertSame('cmd', $input->getCommand());
        self::assertSame('arg1', $input->getArgument(0));
        self::assertSame('val', $input->getOption('key'));
    }
}
