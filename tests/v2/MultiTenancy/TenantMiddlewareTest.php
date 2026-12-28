<?php

declare(strict_types=1);

namespace Xmf\Test\MultiTenancy;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\MultiTenancy\TenantContext;
use Xmf\MultiTenancy\TenantId;
use Xmf\MultiTenancy\TenantMiddleware;
use Xmf\MultiTenancy\TenantMismatchException;
use Xmf\MultiTenancy\TenantScopedCommand;

#[CoversClass(TenantMiddleware::class)]
#[CoversClass(TenantMismatchException::class)]
final class TenantMiddlewareTest extends TestCase
{
    #[Test]
    public function passesNonTenantCommandThrough(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));
        $mw = new TenantMiddleware($ctx);
        $command = new \stdClass();

        $result = $mw->handle($command, fn(object $cmd): string => 'executed');

        self::assertSame('executed', $result);
    }

    #[Test]
    public function passesMatchingTenantCommand(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(42));
        $mw = new TenantMiddleware($ctx);
        $command = $this->createTenantCommand(42);

        $result = $mw->handle($command, fn(object $cmd): string => 'ok');

        self::assertSame('ok', $result);
    }

    #[Test]
    public function throwsOnTenantMismatch(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));
        $mw = new TenantMiddleware($ctx);
        $command = $this->createTenantCommand(99);

        $this->expectException(TenantMismatchException::class);
        $this->expectExceptionMessage('context has tenant 1 but command targets tenant 99');

        $mw->handle($command, fn(object $cmd): string => 'should not reach');
    }

    #[Test]
    public function singleTenantContextSkipsValidation(): void
    {
        $ctx = TenantContext::singleTenant();
        $mw = new TenantMiddleware($ctx);
        $command = $this->createTenantCommand(99);

        $result = $mw->handle($command, fn(object $cmd): string => 'passed');

        self::assertSame('passed', $result);
    }

    #[Test]
    public function delegatesCommandObjectToNext(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(5));
        $mw = new TenantMiddleware($ctx);
        $command = $this->createTenantCommand(5);
        $received = null;

        $mw->handle($command, function (object $cmd) use (&$received): bool {
            $received = $cmd;
            return true;
        });

        self::assertSame($command, $received);
    }

    #[Test]
    public function mismatchExceptionContainsBothIds(): void
    {
        $ex = TenantMismatchException::create(
            TenantId::fromInt(10),
            TenantId::fromInt(20),
        );

        self::assertStringContainsString('tenant 10', $ex->getMessage());
        self::assertStringContainsString('tenant 20', $ex->getMessage());
    }

    private function createTenantCommand(int $tenantId): TenantScopedCommand
    {
        return new class ($tenantId) implements TenantScopedCommand {
            private TenantId $tid;

            public function __construct(int $id)
            {
                $this->tid = TenantId::fromInt($id);
            }

            public function getTenantId(): TenantId
            {
                return $this->tid;
            }
        };
    }
}
