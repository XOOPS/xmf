<?php

declare(strict_types=1);

namespace Xmf\Test\MultiTenancy;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\MultiTenancy\TenantContext;
use Xmf\MultiTenancy\TenantId;
use Xmf\MultiTenancy\TenantNotSetException;

#[CoversClass(TenantContext::class)]
#[CoversClass(TenantNotSetException::class)]
final class TenantContextTest extends TestCase
{
    #[Test]
    public function forTenantReturnsCurrent(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(42));

        self::assertSame(42, $ctx->current()->value);
    }

    #[Test]
    public function forTenantIsMultiTenant(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));

        self::assertTrue($ctx->isMultiTenant());
    }

    #[Test]
    public function singleTenantIsNotMultiTenant(): void
    {
        $ctx = TenantContext::singleTenant();

        self::assertFalse($ctx->isMultiTenant());
    }

    #[Test]
    public function singleTenantCurrentThrows(): void
    {
        $ctx = TenantContext::singleTenant();

        $this->expectException(TenantNotSetException::class);
        $this->expectExceptionMessage('Tenant context has not been initialized for this request.');

        $ctx->current();
    }

    #[Test]
    public function singleTenantCurrentOrNullReturnsNull(): void
    {
        $ctx = TenantContext::singleTenant();

        self::assertNull($ctx->currentOrNull());
    }

    #[Test]
    public function currentOrNullReturnsTenantWhenSet(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(7));

        self::assertSame(7, $ctx->currentOrNull()?->value);
    }

    #[Test]
    public function runAsSwitchesTenantDuringCallback(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));
        $captured = null;

        $ctx->runAs(TenantId::fromInt(99), function () use ($ctx, &$captured): void {
            $captured = $ctx->current()->value;
        });

        self::assertSame(99, $captured);
    }

    #[Test]
    public function runAsRestoresOriginalTenant(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));

        $ctx->runAs(TenantId::fromInt(99), function (): void {
            // do nothing
        });

        self::assertSame(1, $ctx->current()->value);
    }

    #[Test]
    public function runAsRestoresOnException(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));

        try {
            $ctx->runAs(TenantId::fromInt(99), function (): never {
                throw new \RuntimeException('boom');
            });
        } catch (\RuntimeException) {
            // expected
        }

        self::assertSame(1, $ctx->current()->value);
    }

    #[Test]
    public function runAsReturnsCallbackResult(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));

        $result = $ctx->runAs(TenantId::fromInt(5), fn(): string => 'hello');

        self::assertSame('hello', $result);
    }

    #[Test]
    public function runAsNested(): void
    {
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));
        $innerCapture = null;
        $middleCapture = null;

        $ctx->runAs(TenantId::fromInt(10), function () use ($ctx, &$middleCapture, &$innerCapture): void {
            $middleCapture = $ctx->current()->value;
            $ctx->runAs(TenantId::fromInt(20), function () use ($ctx, &$innerCapture): void {
                $innerCapture = $ctx->current()->value;
            });
        });

        self::assertSame(10, $middleCapture);
        self::assertSame(20, $innerCapture);
        self::assertSame(1, $ctx->current()->value);
    }
}
