<?php

declare(strict_types=1);

namespace Xmf\Test\MultiTenancy;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\MultiTenancy\TenantAwareTrait;
use Xmf\MultiTenancy\TenantContext;
use Xmf\MultiTenancy\TenantId;

#[CoversClass(TenantAwareTrait::class)]
final class TenantAwareTraitTest extends TestCase
{
    #[Test]
    public function withoutContextWhereClauseReturnsAlwaysTrue(): void
    {
        $repo = $this->createRepository();

        self::assertSame('1=1', $repo->exposeTenantWhereClause());
    }

    #[Test]
    public function withoutContextTenantDataReturnsEmpty(): void
    {
        $repo = $this->createRepository();

        self::assertSame([], $repo->exposeTenantData());
    }

    #[Test]
    public function withoutContextIsMultiTenantReturnsFalse(): void
    {
        $repo = $this->createRepository();

        self::assertFalse($repo->exposeIsMultiTenant());
    }

    #[Test]
    public function withoutContextCurrentTenantIdReturnsNull(): void
    {
        $repo = $this->createRepository();

        self::assertNull($repo->exposeCurrentTenantId());
    }

    #[Test]
    public function withMultiTenantContextWhereClause(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::forTenant(TenantId::fromInt(42));
        $repo->setTenantContext($ctx);

        self::assertSame('`tenant_id` = 42', $repo->exposeTenantWhereClause());
    }

    #[Test]
    public function withMultiTenantContextTenantData(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::forTenant(TenantId::fromInt(42));
        $repo->setTenantContext($ctx);

        self::assertSame(['tenant_id' => 42], $repo->exposeTenantData());
    }

    #[Test]
    public function withMultiTenantContextIsMultiTenant(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));
        $repo->setTenantContext($ctx);

        self::assertTrue($repo->exposeIsMultiTenant());
    }

    #[Test]
    public function withSingleTenantContextIsNotMultiTenant(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::singleTenant();
        $repo->setTenantContext($ctx);

        self::assertFalse($repo->exposeIsMultiTenant());
    }

    #[Test]
    public function singleTenantContextWhereClauseReturnsAlwaysTrue(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::singleTenant();
        $repo->setTenantContext($ctx);

        self::assertSame('1=1', $repo->exposeTenantWhereClause());
    }

    #[Test]
    public function singleTenantContextTenantDataReturnsEmpty(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::singleTenant();
        $repo->setTenantContext($ctx);

        self::assertSame([], $repo->exposeTenantData());
    }

    #[Test]
    public function customColumnName(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::forTenant(TenantId::fromInt(7));
        $repo->setTenantContext($ctx, 'org_id');

        self::assertSame('`org_id` = 7', $repo->exposeTenantWhereClause());
        self::assertSame(['org_id' => 7], $repo->exposeTenantData());
    }

    #[Test]
    public function reflectsRunAsTenantSwitch(): void
    {
        $repo = $this->createRepository();
        $ctx = TenantContext::forTenant(TenantId::fromInt(1));
        $repo->setTenantContext($ctx);

        $innerClause = null;
        $ctx->runAs(TenantId::fromInt(50), function () use ($repo, &$innerClause): void {
            $innerClause = $repo->exposeTenantWhereClause();
        });

        self::assertSame('`tenant_id` = 50', $innerClause);
        self::assertSame('`tenant_id` = 1', $repo->exposeTenantWhereClause());
    }

    /**
     * @return object&\Xmf\MultiTenancy\TenantAwareTrait
     */
    private function createRepository(): object
    {
        return new class () {
            use TenantAwareTrait;

            public function exposeTenantWhereClause(): string
            {
                return $this->tenantWhereClause();
            }

            /** @return array<string, int> */
            public function exposeTenantData(): array
            {
                return $this->tenantData();
            }

            public function exposeIsMultiTenant(): bool
            {
                return $this->isMultiTenant();
            }

            public function exposeCurrentTenantId(): ?TenantId
            {
                return $this->currentTenantId();
            }
        };
    }
}
