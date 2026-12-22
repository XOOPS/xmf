<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Locale\PluralRules;

#[CoversClass(PluralRules::class)]
final class PluralRulesTest extends TestCase
{
    #[Test]
    public function englishOneAndOther(): void
    {
        self::assertSame('one', PluralRules::category('en_US', 1));
        self::assertSame('other', PluralRules::category('en_US', 2));
    }

    #[Test]
    public function russianOneFewMany(): void
    {
        self::assertSame('one', PluralRules::category('ru_RU', 1));
        self::assertSame('few', PluralRules::category('ru_RU', 2));
        self::assertSame('many', PluralRules::category('ru_RU', 5));
        self::assertSame('many', PluralRules::category('ru_RU', 11));
    }

    #[Test]
    public function arabicZeroOneTwoFewManyOther(): void
    {
        self::assertSame('zero', PluralRules::category('ar', 0));
        self::assertSame('one', PluralRules::category('ar', 1));
        self::assertSame('two', PluralRules::category('ar', 2));
        self::assertSame('few', PluralRules::category('ar', 3));
        self::assertSame('many', PluralRules::category('ar', 11));
    }

    #[Test]
    public function japaneseHasOnlyOther(): void
    {
        self::assertSame('other', PluralRules::category('ja', 0));
        self::assertSame('other', PluralRules::category('ja', 1));
        self::assertSame('other', PluralRules::category('ja', 5));
    }

    #[Test]
    public function polishTwentyTwoIsFew(): void
    {
        self::assertSame('few', PluralRules::category('pl', 22));
    }

    #[Test]
    public function unknownLocaleNeverThrows(): void
    {
        $category = PluralRules::category('xx_XX', 5);
        self::assertIsString($category);
    }

    #[Test]
    public function categoriesForListsExpectedCategories(): void
    {
        self::assertSame(['one', 'other'], PluralRules::categoriesFor('en_US'));
        self::assertSame(['one', 'few', 'many', 'other'], PluralRules::categoriesFor('ru_RU'));
        self::assertSame(['zero', 'one', 'two', 'few', 'many', 'other'], PluralRules::categoriesFor('ar'));
        self::assertSame(['other'], PluralRules::categoriesFor('ja'));
    }

    #[Test]
    public function usingPunicReturnsBool(): void
    {
        self::assertIsBool(PluralRules::usingPunic());
    }

    // ── R-10: the no-Punic donor-table fallback must not truncate fractions ─

    #[Test]
    public function primaryCategoryHandlesFractionsCorrectlyRegardlessOfPunicAvailability(): void
    {
        // With Punic installed (the primary path), a fractional count is
        // already correctly 'other' — this is the end-to-end guarantee.
        self::assertSame('other', PluralRules::category('en_US', 1.5));
    }

    /**
     * Exercises PluralRules::fallbackCategory() directly via reflection,
     * bypassing the Punic-primary branch entirely — Punic IS installed in
     * this repo, so category() alone can never prove the donor-table
     * fallback's own fraction handling in isolation.
     */
    #[Test]
    public function fallbackTableTreatsNonIntegerCountAsOtherRegardlessOfLanguage(): void
    {
        $fallback = new \ReflectionMethod(PluralRules::class, 'fallbackCategory');

        // Without the R-10 guard, (int) abs(1.5) truncates to 1, wrongly
        // producing 'one' for every one/other language below.
        self::assertSame('other', $fallback->invoke(null, 'en_US', 1.5));
        self::assertSame('other', $fallback->invoke(null, 'fr_FR', 1.5));
        self::assertSame('other', $fallback->invoke(null, 'pt', 0.5));

        // A negative fraction must also be treated as 'other', not truncate
        // toward an integer category via abs().
        self::assertSame('other', $fallback->invoke(null, 'en_US', -1.5));

        // Integer-VALUED floats (2.0) are not fractions and must resolve
        // exactly as their int counterpart would.
        self::assertSame($fallback->invoke(null, 'en_US', 1), $fallback->invoke(null, 'en_US', 1.0));
        self::assertSame($fallback->invoke(null, 'ru_RU', 5), $fallback->invoke(null, 'ru_RU', 5.0));
    }

    #[Test]
    public function fallbackTableStillMatchesTheDonorTableForIntegerCounts(): void
    {
        $fallback = new \ReflectionMethod(PluralRules::class, 'fallbackCategory');

        self::assertSame('one', $fallback->invoke(null, 'en_US', 1));
        self::assertSame('other', $fallback->invoke(null, 'en_US', 2));
        self::assertSame('one', $fallback->invoke(null, 'ru_RU', 1));
        self::assertSame('few', $fallback->invoke(null, 'ru_RU', 2));
        self::assertSame('many', $fallback->invoke(null, 'ru_RU', 5));
        self::assertSame('few', $fallback->invoke(null, 'pl', 22));
        self::assertSame('other', $fallback->invoke(null, 'ja', 5));
    }
}
