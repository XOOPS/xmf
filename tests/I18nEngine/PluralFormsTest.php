<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Format\PluralForms;

#[CoversClass(PluralForms::class)]
final class PluralFormsTest extends TestCase
{
    #[Test]
    public function expandPipeSplitsIntoOneAndOther(): void
    {
        self::assertSame(
            ['one' => '{count} item', 'other' => '{count} items'],
            PluralForms::expandPipe('{count} item|{count} items')
        );
    }

    #[Test]
    public function expandPipeWithoutSeparatorUsesSameFormForBoth(): void
    {
        self::assertSame(['one' => 'Save', 'other' => 'Save'], PluralForms::expandPipe('Save'));
    }

    #[Test]
    public function toCategoryMapPassesArrayThrough(): void
    {
        $map = ['one' => '1 item', 'other' => '{count} items'];
        self::assertSame($map, PluralForms::toCategoryMap($map));
    }

    #[Test]
    public function toCategoryMapExpandsPipeString(): void
    {
        self::assertSame(
            ['one' => '{count} item', 'other' => '{count} items'],
            PluralForms::toCategoryMap('{count} item|{count} items')
        );
    }

    #[Test]
    public function toCategoryMapWrapsPlainStringAsOther(): void
    {
        self::assertSame(['other' => 'Save'], PluralForms::toCategoryMap('Save'));
    }

    #[Test]
    public function selectReturnsRawFormWithoutBindingCount(): void
    {
        self::assertSame(
            '{count} items',
            PluralForms::select(['one' => '{count} item', 'other' => '{count} items'], 'en_US', 5)
        );
        self::assertSame(
            '{count} item',
            PluralForms::select(['one' => '{count} item', 'other' => '{count} items'], 'en_US', 1)
        );
    }

    #[Test]
    public function selectFallsBackToOtherWhenCategoryMissing(): void
    {
        self::assertSame(
            'many items',
            PluralForms::select(['other' => 'many items'], 'ru_RU', 5)
        );
    }

    #[Test]
    public function selectFallsBackToFirstFormWhenNoOtherKey(): void
    {
        self::assertSame(
            'only form',
            PluralForms::select(['zero' => 'only form'], 'ar', 100)
        );
    }

    #[Test]
    public function isPluralDetectsMapAndPipeButNotPlainString(): void
    {
        self::assertTrue(PluralForms::isPlural(['one' => 'a', 'other' => 'b']));
        self::assertTrue(PluralForms::isPlural('a|b'));
        self::assertFalse(PluralForms::isPlural('a'));
    }

    // ── R-16: 3+ segment pipe shorthand must ignore the remainder, not fold
    //    it into 'other' ───────────────────────────────────────────────────

    #[Test]
    public function expandPipeWithThreeOrMoreSegmentsIgnoresTheRemainder(): void
    {
        self::assertSame(['one' => 'a', 'other' => 'b'], PluralForms::expandPipe('a|b|c'));
        self::assertSame(['one' => 'a', 'other' => 'b'], PluralForms::expandPipe('a|b|c|d|e'));
    }

    #[Test]
    public function toCategoryMapWithThreeOrMoreSegmentsAlsoIgnoresTheRemainder(): void
    {
        self::assertSame(['one' => 'a', 'other' => 'b'], PluralForms::toCategoryMap('a|b|c'));
    }

    // ── R-14: select() must never throw on a non-string plural form ────────

    #[Test]
    public function selectCoercesANonStringFormInsteadOfThrowing(): void
    {
        // A custom loader/override may supply a non-string form; select()'s
        // return type is string, so it must cast/skip rather than TypeError.
        self::assertSame('1', PluralForms::select(['one' => 1, 'other' => 'ok'], 'en_US', 1));
    }

    #[Test]
    public function selectSkipsANonScalarFormAndFallsThroughToTheNextCandidate(): void
    {
        self::assertSame(
            'fallback',
            PluralForms::select(['one' => ['nested', 'array'], 'other' => 'fallback'], 'en_US', 1)
        );
    }

    #[Test]
    public function selectCoercesABooleanFormWithoutThrowing(): void
    {
        self::assertSame('1', PluralForms::select(['one' => true, 'other' => 'ok'], 'en_US', 1));
    }
}
