<?php

declare(strict_types=1);

namespace Xmf\Test\CommandBus;

use PHPUnit\Framework\TestCase;
use Xmf\CommandBus\CommandBusInterface;
use Xmf\CommandBus\HandlerNotFoundException;
use Xmf\CommandBus\HandlerResolverInterface;
use Xmf\CommandBus\MapHandlerResolver;
use Xmf\CommandBus\MiddlewareInterface;
use Xmf\CommandBus\Middleware\LoggingMiddleware;
use Xmf\CommandBus\Middleware\TransactionMiddleware;
use Xmf\CommandBus\Middleware\ValidationMiddleware;
use Xmf\CommandBus\SimpleCommandBus;
use Xmf\Validation\ConstraintViolation;
use Xmf\Validation\ValidationException;
use Xmf\Validation\ValidationResult;

final class SimpleCommandBusTest extends TestCase
{
    // ----------------------------------------------------------------
    // SimpleCommandBus — dispatch + pipeline
    // ----------------------------------------------------------------

    public function testDispatchRoutesToCorrectHandler(): void
    {
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn(CreatePostCommand $cmd): string => 'created:' . $cmd->title,
        ]);

        $bus = new SimpleCommandBus($resolver);
        $result = $bus->dispatch(new CreatePostCommand('Hello'));

        $this->assertSame('created:Hello', $result);
    }

    public function testDispatchReturnsHandlerResult(): void
    {
        $resolver = new MapHandlerResolver([
            DeletePostCommand::class => fn(DeletePostCommand $cmd): bool => true,
        ]);

        $bus = new SimpleCommandBus($resolver);

        $this->assertTrue($bus->dispatch(new DeletePostCommand(42)));
    }

    public function testDispatchThrowsWhenNoHandlerRegistered(): void
    {
        $resolver = new MapHandlerResolver();
        $bus = new SimpleCommandBus($resolver);

        $this->expectException(HandlerNotFoundException::class);
        $this->expectExceptionMessage('CreatePostCommand');

        $bus->dispatch(new CreatePostCommand('test'));
    }

    public function testImplementsCommandBusInterface(): void
    {
        $bus = new SimpleCommandBus(new MapHandlerResolver());

        $this->assertInstanceOf(CommandBusInterface::class, $bus);
    }

    public function testMiddlewareExecutesInOrder(): void
    {
        $log = [];

        $mw1 = new class ($log) implements MiddlewareInterface {
            /** @param list<string> $log */
            public function __construct(private array &$log)
            {
            }

            public function handle(object $command, callable $next): mixed
            {
                $this->log[] = 'mw1:before';
                $result = $next($command);
                $this->log[] = 'mw1:after';

                return $result;
            }
        };

        $mw2 = new class ($log) implements MiddlewareInterface {
            /** @param list<string> $log */
            public function __construct(private array &$log)
            {
            }

            public function handle(object $command, callable $next): mixed
            {
                $this->log[] = 'mw2:before';
                $result = $next($command);
                $this->log[] = 'mw2:after';

                return $result;
            }
        };

        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => function (CreatePostCommand $cmd) use (&$log): string {
                $log[] = 'handler';

                return 'done';
            },
        ]);

        $bus = new SimpleCommandBus($resolver, $mw1, $mw2);
        $bus->dispatch(new CreatePostCommand('test'));

        $this->assertSame(['mw1:before', 'mw2:before', 'handler', 'mw2:after', 'mw1:after'], $log);
    }

    public function testMiddlewareCanShortCircuit(): void
    {
        $shortCircuit = new class () implements MiddlewareInterface {
            public function handle(object $command, callable $next): mixed
            {
                return 'short-circuited';
            }
        };

        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn() => 'should-not-reach',
        ]);

        $bus = new SimpleCommandBus($resolver, $shortCircuit);

        $this->assertSame('short-circuited', $bus->dispatch(new CreatePostCommand('test')));
    }

    public function testMiddlewareCanModifyResult(): void
    {
        $doubler = new class () implements MiddlewareInterface {
            public function handle(object $command, callable $next): mixed
            {
                $result = $next($command);

                return $result * 2;
            }
        };

        $resolver = new MapHandlerResolver([
            DeletePostCommand::class => fn(DeletePostCommand $cmd): int => $cmd->id,
        ]);

        $bus = new SimpleCommandBus($resolver, $doubler);

        $this->assertSame(84, $bus->dispatch(new DeletePostCommand(42)));
    }

    public function testDispatchWithNoMiddleware(): void
    {
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn(CreatePostCommand $cmd): string => $cmd->title,
        ]);

        $bus = new SimpleCommandBus($resolver);

        $this->assertSame('test', $bus->dispatch(new CreatePostCommand('test')));
    }

    public function testHandlerCanReturnNull(): void
    {
        $resolver = new MapHandlerResolver([
            DeletePostCommand::class => fn(DeletePostCommand $cmd): mixed => null,
        ]);

        $bus = new SimpleCommandBus($resolver);

        $this->assertNull($bus->dispatch(new DeletePostCommand(1)));
    }

    public function testExceptionPropagatesThroughPipeline(): void
    {
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn() => throw new \RuntimeException('boom'),
        ]);

        $bus = new SimpleCommandBus($resolver);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('boom');

        $bus->dispatch(new CreatePostCommand('test'));
    }

    // ----------------------------------------------------------------
    // MapHandlerResolver
    // ----------------------------------------------------------------

    public function testMapResolverRegisterAndResolve(): void
    {
        $resolver = new MapHandlerResolver();
        $handler = fn(CreatePostCommand $cmd): string => 'ok';

        $resolver->register(CreatePostCommand::class, $handler);

        $resolved = $resolver->resolve(new CreatePostCommand('test'));
        $this->assertSame('ok', $resolved(new CreatePostCommand('test')));
    }

    public function testMapResolverThrowsForUnknownCommand(): void
    {
        $resolver = new MapHandlerResolver();

        $this->expectException(HandlerNotFoundException::class);
        $resolver->resolve(new CreatePostCommand('test'));
    }

    public function testMapResolverFactoryPattern(): void
    {
        $callCount = 0;
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => function () use (&$callCount): callable {
                $callCount++;

                return fn(CreatePostCommand $cmd): string => 'factory:' . $cmd->title;
            },
        ]);

        // First resolve triggers factory
        $handler1 = $resolver->resolve(new CreatePostCommand('a'));
        $this->assertSame(1, $callCount);
        $this->assertSame('factory:a', $handler1(new CreatePostCommand('a')));

        // Second resolve uses cache
        $handler2 = $resolver->resolve(new CreatePostCommand('b'));
        $this->assertSame(1, $callCount);
        $this->assertSame('factory:b', $handler2(new CreatePostCommand('b')));
    }

    public function testMapResolverDirectCallableCached(): void
    {
        $handler = fn(CreatePostCommand $cmd): string => 'direct';
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => $handler,
        ]);

        $resolved1 = $resolver->resolve(new CreatePostCommand('a'));
        $resolved2 = $resolver->resolve(new CreatePostCommand('b'));

        $this->assertSame($resolved1, $resolved2);
    }

    public function testMapResolverReRegisterClearsCache(): void
    {
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn(CreatePostCommand $cmd): string => 'v1',
        ]);

        $v1 = $resolver->resolve(new CreatePostCommand('test'));
        $this->assertSame('v1', $v1(new CreatePostCommand('test')));

        $resolver->register(CreatePostCommand::class, fn(CreatePostCommand $cmd): string => 'v2');
        $v2 = $resolver->resolve(new CreatePostCommand('test'));
        $this->assertSame('v2', $v2(new CreatePostCommand('test')));
    }

    public function testMapResolverImplementsInterface(): void
    {
        $resolver = new MapHandlerResolver();

        $this->assertInstanceOf(HandlerResolverInterface::class, $resolver);
    }

    public function testMapResolverConstructorAcceptsInitialMap(): void
    {
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn(CreatePostCommand $cmd): string => 'from-map',
            DeletePostCommand::class => fn(DeletePostCommand $cmd): bool => true,
        ]);

        $this->assertSame('from-map', ($resolver->resolve(new CreatePostCommand('test')))(new CreatePostCommand('test')));
        $this->assertTrue(($resolver->resolve(new DeletePostCommand(1)))(new DeletePostCommand(1)));
    }

    public function testMapResolverFactoryReturningNonCallableThrows(): void
    {
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn(): string => 'not-callable',
        ]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('must return a callable');

        $resolver->resolve(new CreatePostCommand('test'));
    }

    // ----------------------------------------------------------------
    // HandlerNotFoundException
    // ----------------------------------------------------------------

    public function testHandlerNotFoundExceptionMessage(): void
    {
        $exception = HandlerNotFoundException::forCommand(new CreatePostCommand('test'));

        $this->assertStringContainsString('CreatePostCommand', $exception->getMessage());
        $this->assertStringContainsString('No handler registered', $exception->getMessage());
    }

    public function testHandlerNotFoundExceptionIsRuntimeException(): void
    {
        $exception = HandlerNotFoundException::forCommand(new CreatePostCommand('test'));

        $this->assertInstanceOf(\RuntimeException::class, $exception);
    }

    // ----------------------------------------------------------------
    // LoggingMiddleware
    // ----------------------------------------------------------------

    public function testLoggingMiddlewareLogsStartAndEnd(): void
    {
        $messages = [];
        $logger = function (string $msg) use (&$messages): void {
            $messages[] = $msg;
        };

        $mw = new LoggingMiddleware($logger);
        $result = $mw->handle(
            new CreatePostCommand('test'),
            fn(object $cmd): string => 'ok',
        );

        $this->assertSame('ok', $result);
        $this->assertCount(2, $messages);
        $this->assertStringContainsString('Dispatching', $messages[0]);
        $this->assertStringContainsString('CreatePostCommand', $messages[0]);
        $this->assertStringContainsString('Completed', $messages[1]);
        $this->assertStringContainsString('ms', $messages[1]);
    }

    public function testLoggingMiddlewareLogsExceptions(): void
    {
        $messages = [];
        $logger = function (string $msg) use (&$messages): void {
            $messages[] = $msg;
        };

        $mw = new LoggingMiddleware($logger);

        try {
            $mw->handle(
                new CreatePostCommand('test'),
                fn() => throw new \RuntimeException('boom'),
            );
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertCount(2, $messages);
        $this->assertStringContainsString('Dispatching', $messages[0]);
        $this->assertStringContainsString('Failed', $messages[1]);
        $this->assertStringContainsString('boom', $messages[1]);
        $this->assertStringContainsString('RuntimeException', $messages[1]);
    }

    public function testLoggingMiddlewareRethrowsException(): void
    {
        $mw = new LoggingMiddleware(fn(string $msg): null => null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('boom');

        $mw->handle(
            new CreatePostCommand('test'),
            fn() => throw new \RuntimeException('boom'),
        );
    }

    public function testLoggingMiddlewareDefaultLogger(): void
    {
        // Just verify it constructs without error — default uses error_log
        $mw = new LoggingMiddleware();

        $this->assertInstanceOf(MiddlewareInterface::class, $mw);
    }

    public function testLoggingMiddlewareImplementsInterface(): void
    {
        $mw = new LoggingMiddleware(fn(string $msg): null => null);

        $this->assertInstanceOf(MiddlewareInterface::class, $mw);
    }

    // ----------------------------------------------------------------
    // TransactionMiddleware
    // ----------------------------------------------------------------

    public function testTransactionMiddlewareCommitsOnSuccess(): void
    {
        $log = [];
        $db = $this->createMockDb($log);

        $mw = new TransactionMiddleware($db);
        $result = $mw->handle(
            new CreatePostCommand('test'),
            fn(object $cmd): string => 'ok',
        );

        $this->assertSame('ok', $result);
        $this->assertSame(['BEGIN', 'COMMIT'], $log);
    }

    public function testTransactionMiddlewareRollsBackOnException(): void
    {
        $log = [];
        $db = $this->createMockDb($log);

        $mw = new TransactionMiddleware($db);

        try {
            $mw->handle(
                new CreatePostCommand('test'),
                fn() => throw new \RuntimeException('fail'),
            );
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame(['BEGIN', 'ROLLBACK'], $log);
    }

    public function testTransactionMiddlewareRethrowsException(): void
    {
        $log = [];
        $db = $this->createMockDb($log);

        $mw = new TransactionMiddleware($db);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('fail');

        $mw->handle(
            new CreatePostCommand('test'),
            fn() => throw new \RuntimeException('fail'),
        );
    }

    public function testTransactionMiddlewareImplementsInterface(): void
    {
        $log = [];
        $db = $this->createMockDb($log);

        $mw = new TransactionMiddleware($db);

        $this->assertInstanceOf(MiddlewareInterface::class, $mw);
    }

    // ----------------------------------------------------------------
    // ValidationMiddleware
    // ----------------------------------------------------------------

    public function testValidationMiddlewarePassesValidCommand(): void
    {
        $mw = new ValidationMiddleware();
        $cmd = new ValidatableCommand('Hello World');

        $result = $mw->handle($cmd, fn(object $cmd): string => 'ok');

        $this->assertSame('ok', $result);
    }

    public function testValidationMiddlewareThrowsOnInvalidCommand(): void
    {
        $mw = new ValidationMiddleware();
        $cmd = new ValidatableCommand(''); // empty title fails validation

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Title is required');

        $mw->handle($cmd, fn(object $cmd): string => 'should-not-reach');
    }

    public function testValidationMiddlewareSkipsCommandWithoutValidate(): void
    {
        $mw = new ValidationMiddleware();
        $cmd = new CreatePostCommand('test'); // no validate() method

        $result = $mw->handle($cmd, fn(object $cmd): string => 'ok');

        $this->assertSame('ok', $result);
    }

    public function testValidationMiddlewareImplementsInterface(): void
    {
        $mw = new ValidationMiddleware();

        $this->assertInstanceOf(MiddlewareInterface::class, $mw);
    }

    // ----------------------------------------------------------------
    // Full Pipeline Integration
    // ----------------------------------------------------------------

    public function testFullPipelineWithAllMiddleware(): void
    {
        $messages = [];
        $txLog = [];
        $db = $this->createMockDb($txLog);

        $resolver = new MapHandlerResolver([
            ValidatableCommand::class => fn(ValidatableCommand $cmd): string => 'saved:' . $cmd->title,
        ]);

        $bus = new SimpleCommandBus(
            $resolver,
            new LoggingMiddleware(function (string $msg) use (&$messages): void {
                $messages[] = $msg;
            }),
            new TransactionMiddleware($db),
            new ValidationMiddleware(),
        );

        $result = $bus->dispatch(new ValidatableCommand('Hello'));

        $this->assertSame('saved:Hello', $result);
        $this->assertSame(['BEGIN', 'COMMIT'], $txLog);
        $this->assertCount(2, $messages);
        $this->assertStringContainsString('Dispatching', $messages[0]);
        $this->assertStringContainsString('Completed', $messages[1]);
    }

    public function testFullPipelineValidationFailureRollsBack(): void
    {
        $txLog = [];
        $db = $this->createMockDb($txLog);

        $resolver = new MapHandlerResolver([
            ValidatableCommand::class => fn(): string => 'should-not-reach',
        ]);

        $bus = new SimpleCommandBus(
            $resolver,
            new TransactionMiddleware($db),
            new ValidationMiddleware(),
        );

        try {
            $bus->dispatch(new ValidatableCommand(''));
        } catch (ValidationException) {
            // expected
        }

        $this->assertSame(['BEGIN', 'ROLLBACK'], $txLog);
    }

    public function testFullPipelineHandlerExceptionRollsBack(): void
    {
        $txLog = [];
        $db = $this->createMockDb($txLog);

        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn() => throw new \RuntimeException('db-error'),
        ]);

        $bus = new SimpleCommandBus(
            $resolver,
            new TransactionMiddleware($db),
        );

        try {
            $bus->dispatch(new CreatePostCommand('test'));
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame(['BEGIN', 'ROLLBACK'], $txLog);
    }

    public function testMultipleCommandTypes(): void
    {
        $resolver = new MapHandlerResolver([
            CreatePostCommand::class => fn(CreatePostCommand $cmd): string => 'created:' . $cmd->title,
            DeletePostCommand::class => fn(DeletePostCommand $cmd): string => 'deleted:' . $cmd->id,
        ]);

        $bus = new SimpleCommandBus($resolver);

        $this->assertSame('created:Hello', $bus->dispatch(new CreatePostCommand('Hello')));
        $this->assertSame('deleted:42', $bus->dispatch(new DeletePostCommand(42)));
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    /**
     * @param list<string> $log
     */
    private function createMockDb(array &$log): \XoopsDatabase
    {
        return new class ($log) extends \XoopsDatabase {
            /** @param list<string> $log */
            public function __construct(private array &$log)
            {
            }

            public function exec(string $sql): int|bool
            {
                $this->log[] = trim($sql);

                return true;
            }

            public function query(string $sql): int|bool
            {
                return true;
            }

            public function prefix(?string $tablename = null): string
            {
                return $tablename ?? '';
            }

            public function fetchArray(mixed $result): array|false
            {
                return false;
            }

            public function fetchBoth(mixed $result): array|false
            {
                return false;
            }

            public function fetchRow(mixed $result): array|false
            {
                return false;
            }

            public function getInsertId(): int
            {
                return 0;
            }

            public function getRowsNum(mixed $result): int
            {
                return 0;
            }

            public function getAffectedRows(): int
            {
                return 0;
            }

            public function quote(string $string): string
            {
                return "'" . addslashes($string) . "'";
            }

            public function quoteString(string $string): string
            {
                return $this->quote($string);
            }

            public function freeRecordSet(mixed $result): void
            {
            }

            public function error(): string
            {
                return '';
            }

            public function errno(): int
            {
                return 0;
            }

            public function genId(string $sequence): int
            {
                return 0;
            }
        };
    }
}

// ----------------------------------------------------------------
// Test Command DTOs
// ----------------------------------------------------------------

/**
 * @internal Test fixture
 */
final readonly class CreatePostCommand
{
    public function __construct(
        public string $title,
    ) {
    }
}

/**
 * @internal Test fixture
 */
final readonly class DeletePostCommand
{
    public function __construct(
        public int $id,
    ) {
    }
}

/**
 * @internal Test fixture — command with validate() method
 */
final readonly class ValidatableCommand
{
    public function __construct(
        public string $title,
    ) {
    }

    public function validate(): ValidationResult
    {
        $violations = [];
        if ($this->title === '') {
            $violations[] = new ConstraintViolation(
                field: 'title',
                message: 'Title is required',
                rule: 'required',
            );
        }

        return new ValidationResult($violations);
    }
}
