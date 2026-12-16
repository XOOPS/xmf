<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Highlighter;

/**
 * Highlighter::apply() never matches inside a character reference.
 * "a &amp; b" searched for "amp" gave "a &<mark>amp</mark>; b": a broken entity.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(Highlighter::class)]
final class HighlighterEntityTest extends TestCase
{
    #[Test]
    public function oversizedTermKeepsUsefulHighlights(): void
    {
        $terms = ['new', 'news', str_repeat('x', 70000)];
        // The individual terms fit but the combined pattern may exceed the PCRE build limit.
        self::assertSame('<mark>news</mark>', Highlighter::applyPlainText([
            str_repeat('a', 32000), str_repeat('b', 32000), 'news',
        ], 'news'));
        self::assertSame('<mark>News</mark> &amp; events', Highlighter::applyPlainText($terms, 'News & events'));
        self::assertSame("<mark>News</mark>\u{FFFD}", Highlighter::applyPlainText($terms, "News\xFF"));
    }

    #[Test]
    public function plainTextKeepsTheLongestThirtyTwoDistinctTerms(): void
    {
        $terms = array_map(static fn (int $n): string => sprintf('tag%02d', $n), range(1, 32));
        $terms[] = 'longest phrase';
        self::assertSame('<mark>longest phrase</mark> tag32 <mark>tag31</mark>',
            Highlighter::applyPlainText($terms, 'longest phrase tag32 tag31'));
    }

    #[Test]
    public function termsThatMatchEachOtherShareOneSlot(): void
    {
        // "/iu" compares by simple case folding: Σ, σ and ς are one term, İ and i̇ are two
        $terms = array_map(static fn (int $n): string => sprintf('tag%02d', $n), range(1, 30));
        self::assertSame('<mark>x</mark>', Highlighter::applyPlainText([...$terms, 'Σ', 'ς', 'σ', 'x'], 'x'));
        self::assertSame('x', Highlighter::applyPlainText([...$terms, 'İ', "i\u{0307}", 'x'], 'x'));
    }

    #[Test]
    public function theBytewiseMatcherKeepsTermsItTellsApart(): void
    {
        // invalid UTF-8 in the text: "/i" without "u" folds ASCII only, so "Σ" does not match "ς"
        self::assertSame("<mark>ς</mark>\u{FFFD}", Highlighter::applyPlainText(['Σ', 'ς'], "ς\xFF"));
        self::assertSame("<mark>X</mark>\u{FFFD}", Highlighter::applyPlainText(['x', 'X'], "X\xFF"));
    }

    #[Test]
    public function theLocaleChangesNeitherBytewiseCaseFoldingNorTheTermSplit(): void
    {
        $previous = setlocale(LC_CTYPE, '0');
        // Windows-1252 makes 0x8A ("Š") and 0x9A ("š") a case pair: the second bytes of "Ê" and "Ú"
        if (false === setlocale(LC_CTYPE, 'English_United States.1252', 'en_US.CP1252', 'en_US.cp1252')) {
            self::markTestSkipped('no Windows-1252 locale here');
        }
        try {
            $plain = Highlighter::applyPlainText(['Ê'], "Ú\xFF");
            $ascii = Highlighter::applyPlainText(['x', 'ab'], "X aB\xFF");
            // 0xA0, white space there, is the second byte of "à": the term stays whole
            $split = Highlighter::applyPlainText('àbc', "abc\xFF");
            $words = Highlighter::applyPlainText("x\t\ny", 'x y');
        } finally {
            setlocale(LC_CTYPE, (string) $previous);
        }

        self::assertSame("Ú\u{FFFD}", $plain);
        self::assertSame("<mark>X</mark> <mark>aB</mark>\u{FFFD}", $ascii);
        self::assertSame("abc\u{FFFD}", $split);
        self::assertSame('<mark>x</mark> <mark>y</mark>', $words);
    }

    #[Test]
    public function aLongAsciiTermStillHighlightsInTextThatIsNotValidUtf8(): void
    {
        // the character-boundary check goes only around terms with bytes above 127
        $term = str_repeat('a', 32000);

        self::assertSame("<mark>$term</mark>\u{FFFD}", Highlighter::applyPlainText($term, $term . "\xFF"));
    }

    #[Test]
    public function thirtyTwoNonAsciiTermsShareOneCharacterBoundaryCheck(): void
    {
        $terms = array_map(static fn (int $i): string => sprintf('é%02d', $i), range(1, 32));

        self::assertSame("<mark>é01</mark>\u{FFFD}", Highlighter::applyPlainText($terms, "é01\xFF"));
    }

    #[Test]
    public function aTermWithBytesAbove127StillWinsOverItsAsciiPrefix(): void
    {
        // "ab" matches where "abé" does, and "abé" is longer: the longest still wins
        self::assertSame("<mark>abé</mark>\u{FFFD}", Highlighter::applyPlainText(['ab', 'abé'], "abé\xFF"));
        self::assertSame("<mark>abé</mark> <mark>ab</mark>\u{FFFD}", Highlighter::applyPlainText(['abé', 'ab'], "abé ab\xFF"));
    }

    #[Test]
    public function theBytewiseMatcherNeverSplitsAValidCharacter(): void
    {
        // "\xA9" is the second byte of "©" (C2 A9): matching it would break "©" in two
        self::assertSame("©\u{FFFD}", Highlighter::applyPlainText(["\xA9"], "©\xFF"));
        // one byte into each of a 3- and a 4-byte character, and the first two bytes of "€"
        self::assertSame("€😀\u{FFFD}", Highlighter::applyPlainText(["\x82\xAC", "\x9F\x98\x80", "\xE2\x82"], "€😀\xFF"));
        // a longer term that would end inside "é" gives way to a shorter one that does not
        self::assertSame("<mark>ab</mark>é\u{FFFD}", Highlighter::applyPlainText(["ab\xC3", 'ab'], "abé\xFF"));
        // whole characters and stray bytes still match
        self::assertSame("<mark>©</mark>\u{FFFD}", Highlighter::applyPlainText(['©'], "©\xFF"));
        self::assertSame("a<mark>\u{FFFD}</mark>", Highlighter::applyPlainText(["\xFF"], "a\xFF"));
        self::assertSame("<mark>\u{FFFD}\u{FFFD}</mark>", Highlighter::applyPlainText(["\xC3\xC3"], "\xC3\xC3"));
    }

    #[Test]
    public function aTermThatIsNotValidUtf8IsLeftOutOfValidText(): void
    {
        // "\xC3" and "\xA9" are each broken, though joined they read as "é"
        self::assertSame('<mark>ς</mark>', Highlighter::applyPlainText(['Σ', 'ς', "\xC3", "\xA9"], 'ς'));
        // a broken term would match a byte inside "©" and split it
        self::assertSame('©', Highlighter::applyPlainText(["\xA9"], '©'));
        // it takes no slot either: Σ and ς share one, so xx is the 32nd term
        $terms = array_map(static fn (int $n): string => sprintf('t%02d', $n), range(1, 30));
        self::assertSame('<mark>σ</mark> <mark>xx</mark>', Highlighter::applyPlainText([...$terms, 'Σ', 'ς', 'xx', "\xFF"], 'σ xx'));
    }

    #[Test]
    public function theLongestTermIsCountedInCharacters(): void
    {
        // the Kelvin sign is three bytes but one character: it matches "k", "ka" matches two
        self::assertSame('<mark>ka</mark>', Highlighter::applyPlainText(["\u{212A}", 'ka'], 'ka'));
        self::assertSame('<mark>ka</mark>', Highlighter::applyPlainText(['k', "\u{212A}", 'ka'], 'ka'));
    }

    #[Test]
    public function plainMatchesAreWrappedAsBefore(): void
    {
        self::assertSame('a <mark>cat</mark> sat', Highlighter::apply('cat', 'a cat sat'));
        self::assertSame('<mark>Cat</mark> and <mark>cat</mark>', Highlighter::apply('cat', 'Cat and cat'));
        self::assertSame('<b class="cat"><mark>cat</mark></b>', Highlighter::apply('cat', '<b class="cat">cat</b>'));
        self::assertSame('<mark>café</mark>', Highlighter::apply('café', 'café'));
    }

    #[Test]
    public function aNamedEntityStaysWhole(): void
    {
        self::assertSame('a &amp; b', Highlighter::apply('amp', 'a &amp; b'));
        self::assertSame('&lt;x&gt;', Highlighter::apply('lt', '&lt;x&gt;'));
        self::assertSame('<mark>a</mark> &amp; b', Highlighter::apply('a', 'a &amp; b'));
    }

    #[Test]
    public function everyNameHtmlDefinesStaysWhole(): void
    {
        // aliases and names outside HTML 4 too
        self::assertSame('a &AMP; b', Highlighter::apply('amp', 'a &AMP; b'));
        self::assertSame('it&apos;s', Highlighter::apply('apos', 'it&apos;s'));
        self::assertSame('a&nbsp;b', Highlighter::apply('nbsp', 'a&nbsp;b'));
        self::assertSame('&NotEqualTilde;', Highlighter::apply('equal', '&NotEqualTilde;'));
    }

    #[Test]
    public function aNameHtmlDoesNotDefineIsText(): void
    {
        self::assertSame('&<mark>cat</mark>; x', Highlighter::apply('cat', '&cat; x'));
        self::assertSame('<mark>x &cat</mark>; y', Highlighter::apply(['x &cat'], 'x &cat; y'), 'a match may cross its edge');
        self::assertSame('&<mark>cat</mark>; &amp; <mark>cat</mark>', Highlighter::apply('cat', '&cat; &amp; cat'));
    }

    #[Test]
    public function aStartDecodedWithoutTheSemicolonStaysWhole(): void
    {
        // a browser shows "&copycat;" as "©cat;": "&copy" is one unit, "cat;" is text
        self::assertSame('&copycat;', Highlighter::apply('copy', '&copycat;'));
        self::assertSame('&copy<mark>cat</mark>;', Highlighter::apply('cat', '&copycat;'));
        self::assertSame('&frac12<mark>x</mark>;', Highlighter::apply('x', '&frac12x;'), 'the longest name');
        self::assertSame('&notit;', Highlighter::apply('not', '&notit;'));
        self::assertSame('&AMPle;', Highlighter::apply('amp', '&AMPle;'));
    }

    #[Test]
    public function numericEntitiesStayWhole(): void
    {
        self::assertSame('it&#39;s', Highlighter::apply('39', 'it&#39;s'));
        self::assertSame('it&#x27;s', Highlighter::apply('x27', 'it&#x27;s'));
        self::assertSame('it&#X27;s', Highlighter::apply('27', 'it&#X27;s'));
        self::assertSame('<mark>39</mark> it&#39;s', Highlighter::apply('39', '39 it&#39;s'));
    }

    #[Test]
    public function aMatchThatWouldCrossAnEntityIsNotWrapped(): void
    {
        self::assertSame('b&amp;c', Highlighter::apply('b&', 'b&amp;c'));
        self::assertSame('x&amp;y', Highlighter::apply('&amp', 'x&amp;y'));
    }

    #[Test]
    public function aBareAmpersandIsOrdinaryText(): void
    {
        self::assertSame('<mark>AT&T</mark>', Highlighter::apply('AT&T', 'AT&T'));
        self::assertSame('a & <mark>b</mark>', Highlighter::apply('b', 'a & b'));
        self::assertSame('&amp <mark>b</mark>', Highlighter::apply('b', '&amp b'), 'the text after a reference without a semicolon');
    }

    #[Test]
    public function aReferenceWithoutItsSemicolonStaysWhole(): void
    {
        // browsers decode numeric references and the legacy names without the semicolon
        self::assertSame('a &amp b', Highlighter::apply('amp', 'a &amp b'));
        self::assertSame('&#39 x', Highlighter::apply('39', '&#39 x'));
        self::assertSame('&#x27 x', Highlighter::apply('x27', '&#x27 x'));
        self::assertSame('&#39<mark>x</mark>', Highlighter::apply('x', '&#39x'), 'the digits end the reference');
        self::assertSame('&amp<mark>le</mark>', Highlighter::apply('le', '&ample'), 'the longest legacy name at the start');
        self::assertSame('&copy<mark>cat</mark>', Highlighter::apply('cat', '&copycat'));
        // a name that is no legacy name is text without its semicolon
        self::assertSame('&<mark>cat</mark> x', Highlighter::apply('cat', '&cat x'));
        self::assertSame('&<mark>hellip</mark> x', Highlighter::apply('hellip', '&hellip x'));
    }

    #[Test]
    public function emptyInputs(): void
    {
        self::assertSame('', Highlighter::apply('x', ''));
        self::assertSame('a &amp; b', Highlighter::apply('', 'a &amp; b'));
        self::assertSame('&amp;', Highlighter::apply('amp', '&amp;'));
    }

    #[Test]
    public function aListOfWordsSkipsEntitiesToo(): void
    {
        self::assertSame('<mark>x</mark> &quot;<mark>y</mark>&quot;', Highlighter::apply(['x', 'y', 'quot'], 'x &quot;y&quot;'));
    }

    #[Test]
    public function invalidUtf8TextStillSkipsEntities(): void
    {
        // The bytewise fallback path: the text is not valid UTF-8.
        $text = "\xff &amp; amp";
        self::assertSame("\xff &amp; <mark>amp</mark>", Highlighter::apply('amp', $text));
    }
}
