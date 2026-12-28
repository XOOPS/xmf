<?php

declare(strict_types=1);

namespace Xmf\Test\Console;

use PHPUnit\Framework\TestCase;
use Xmf\Console\Application;
use Xmf\Console\CommandInterface;
use Xmf\Console\Input;
use Xmf\Console\Output;

final class ApplicationTest extends TestCase
{
    public function testAddAndHas(): void
    {
        $app = new Application();
        $cmd = $this->createCommand('test:cmd', 'A test command');

        $app->add($cmd);

        self::assertTrue($app->has('test:cmd'));
        self::assertFalse($app->has('other'));
        self::assertSame($cmd, $app->get('test:cmd'));
        self::assertNull($app->get('other'));
    }

    public function testRunExecutesCommand(): void
    {
        $app = new Application();
        $app->add($this->createCommand('greet', 'Say hello'));

        $input = Input::fromArgv(['bin/console', 'greet']);
        $output = new Output();

        $exitCode = $app->run($input, $output);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Executed: greet', $output->getBuffer());
    }

    public function testRunUnknownCommandReturns1(): void
    {
        $app = new Application();

        $input = Input::fromArgv(['bin/console', 'nonexistent']);
        $output = new Output();

        $exitCode = $app->run($input, $output);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('Unknown command', $output->getErrorBuffer());
    }

    public function testRunEmptyShowsHelp(): void
    {
        $app = new Application('TestApp', '2.0');
        $app->add($this->createCommand('foo', 'Does foo'));

        $input = Input::fromArgv(['bin/console']);
        $output = new Output();

        $exitCode = $app->run($input, $output);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('TestApp v2.0', $output->getBuffer());
        self::assertStringContainsString('foo', $output->getBuffer());
        self::assertStringContainsString('Does foo', $output->getBuffer());
    }

    public function testRunHelpFlag(): void
    {
        $app = new Application();

        $input = Input::fromArgv(['bin/console', '--help']);
        $output = new Output();

        $exitCode = $app->run($input, $output);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Available commands', $output->getBuffer());
    }

    public function testRunListCommand(): void
    {
        $app = new Application();
        $app->add($this->createCommand('a', 'First'));
        $app->add($this->createCommand('b', 'Second'));

        $input = Input::fromArgv(['bin/console', 'list']);
        $output = new Output();

        $exitCode = $app->run($input, $output);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('a', $output->getBuffer());
        self::assertStringContainsString('b', $output->getBuffer());
    }

    public function testRunCatchesExceptions(): void
    {
        $app = new Application();
        $app->add($this->createFailingCommand('boom', 'Explodes'));

        $input = Input::fromArgv(['bin/console', 'boom']);
        $output = new Output();

        $exitCode = $app->run($input, $output);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('Kaboom', $output->getErrorBuffer());
    }

    public function testGetCommands(): void
    {
        $app = new Application();
        $app->add($this->createCommand('x', 'X'));
        $app->add($this->createCommand('y', 'Y'));

        $cmds = $app->getCommands();
        self::assertCount(2, $cmds);
        self::assertArrayHasKey('x', $cmds);
        self::assertArrayHasKey('y', $cmds);
    }

    public function testHelpWithNoCommands(): void
    {
        $app = new Application();

        $input = Input::fromArgv(['bin/console']);
        $output = new Output();

        $app->run($input, $output);

        self::assertStringContainsString('(none)', $output->getBuffer());
    }

    public function testFluentAdd(): void
    {
        $app = new Application();
        $result = $app->add($this->createCommand('a', 'A'));

        self::assertSame($app, $result);
    }

    private function createCommand(string $name, string $description): CommandInterface
    {
        return new class ($name, $description) implements CommandInterface {
            public function __construct(
                private readonly string $name,
                private readonly string $desc,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function getDescription(): string
            {
                return $this->desc;
            }

            public function execute(Input $input, Output $output): int
            {
                $output->writeln("Executed: {$this->name}");
                return 0;
            }
        };
    }

    private function createFailingCommand(string $name, string $description): CommandInterface
    {
        return new class ($name, $description) implements CommandInterface {
            public function __construct(
                private readonly string $name,
                private readonly string $desc,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function getDescription(): string
            {
                return $this->desc;
            }

            public function execute(Input $input, Output $output): int
            {
                throw new \RuntimeException('Kaboom');
            }
        };
    }
}
