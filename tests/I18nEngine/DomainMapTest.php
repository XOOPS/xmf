<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Catalog\DomainMap;

#[CoversClass(DomainMap::class)]
final class DomainMapTest extends TestCase
{
    #[Test]
    public function normalizeTrimsAndLowercases(): void
    {
        self::assertSame('main', DomainMap::normalize(' Main '));
        self::assertSame('admin', DomainMap::normalize('ADMIN'));
    }

    #[Test]
    public function normalizeFallsBackToMainOnInvalidSyntax(): void
    {
        self::assertSame('main', DomainMap::normalize(''));
        self::assertSame('main', DomainMap::normalize('1bad'));
        self::assertSame('main', DomainMap::normalize('has space'));
        self::assertSame('main', DomainMap::normalize('Has-Dash'));
    }

    #[Test]
    public function normalizeAcceptsCustomModuleDomain(): void
    {
        self::assertSame('coverage', DomainMap::normalize('coverage'));
    }

    #[Test]
    public function isReservedDetectsReservedDomains(): void
    {
        self::assertTrue(DomainMap::isReserved('main'));
        self::assertTrue(DomainMap::isReserved('core'));
        self::assertFalse(DomainMap::isReserved('coverage'));
    }

    #[Test]
    public function legacyFileMapsCoreToGlobal(): void
    {
        self::assertSame('global', DomainMap::legacyFile('core'));
        self::assertSame('main', DomainMap::legacyFile('main'));
    }

    #[Test]
    public function constantPrefixMapsKnownDomains(): void
    {
        self::assertSame('_MD_', DomainMap::constantPrefix('main'));
        self::assertSame('_AM_', DomainMap::constantPrefix('admin'));
        self::assertSame('_MI_', DomainMap::constantPrefix('modinfo'));
        self::assertSame('_MD_', DomainMap::constantPrefix('mail'));
        self::assertSame('_MB_', DomainMap::constantPrefix('blocks'));
        self::assertSame('_', DomainMap::constantPrefix('core'));
        self::assertSame('_', DomainMap::constantPrefix('global'));
        self::assertSame('_', DomainMap::constantPrefix('coverage'));
    }
}
