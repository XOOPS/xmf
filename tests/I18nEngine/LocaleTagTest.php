<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Locale\LocaleTag;

#[CoversClass(LocaleTag::class)]
final class LocaleTagTest extends TestCase
{
    #[Test]
    public function normalizeAcceptsHyphenForm(): void
    {
        self::assertSame('pt_BR', LocaleTag::normalize('pt-br'));
    }

    #[Test]
    public function normalizeAcceptsUnderscoreForm(): void
    {
        self::assertSame('pt_BR', LocaleTag::normalize('pt_BR'));
    }

    #[Test]
    public function normalizeAcceptsLegacyFolderNameFirst(): void
    {
        self::assertSame('pt_BR', LocaleTag::normalize('portuguesebr'));
        self::assertSame('en_US', LocaleTag::normalize('english'));
    }

    #[Test]
    public function normalizeReturnsNullForInvalidTag(): void
    {
        self::assertNull(LocaleTag::normalize(''));
        self::assertNull(LocaleTag::normalize('1'));
        self::assertNull(LocaleTag::normalize('!!!'));
    }

    #[Test]
    public function normalizeHandlesScriptAndRegion(): void
    {
        self::assertSame('zh_Hant_TW', LocaleTag::normalize('zh-hant-tw'));
    }

    #[Test]
    public function ofBuildsInstanceOrNull(): void
    {
        $tag = LocaleTag::of('en-US');
        self::assertInstanceOf(LocaleTag::class, $tag);
        self::assertSame('en_US', $tag->canonical);

        self::assertNull(LocaleTag::of('!!!'));
    }

    #[Test]
    public function isCanonicalRejectsNonCanonicalCasing(): void
    {
        self::assertFalse(LocaleTag::isCanonical('EN_us'));
        self::assertFalse(LocaleTag::isCanonical('en_us'));
        self::assertTrue(LocaleTag::isCanonical('en_US'));
    }

    #[Test]
    public function assertCanonicalThrowsOnInvalid(): void
    {
        $this->expectException(PathException::class);
        LocaleTag::assertCanonical('en_us');
    }

    #[Test]
    public function assertCanonicalReturnsValueOnSuccess(): void
    {
        self::assertSame('en_US', LocaleTag::assertCanonical('en_US'));
    }

    #[Test]
    public function bcp47ReturnsHyphenJoinedForm(): void
    {
        $tag = new LocaleTag('pt_BR');
        self::assertSame('pt-BR', $tag->bcp47());
    }

    #[Test]
    public function baseLanguageReturnsFirstSubtag(): void
    {
        $tag = new LocaleTag('pt_BR');
        self::assertSame('pt', $tag->baseLanguage());
    }

    #[Test]
    public function legacyFolderResolvesViaLegacyCodes(): void
    {
        $tag = new LocaleTag('en_US');
        self::assertSame('english', $tag->legacyFolder());
    }

    #[Test]
    public function toStringReturnsCanonical(): void
    {
        $tag = new LocaleTag('en_US');
        self::assertSame('en_US', (string) $tag);
    }
}
