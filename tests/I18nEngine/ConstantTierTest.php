<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Catalog\ConstantTier;
use Xmf\I18n\Translator;

#[CoversClass(ConstantTier::class)]
final class ConstantTierTest extends TestCase
{
    #[Test]
    public function isEligibleAcceptsUnderscorePrefixedAllCaps(): void
    {
        self::assertTrue(ConstantTier::isEligible('_TEST_KEY'));
        self::assertFalse(ConstantTier::isEligible('TEST_KEY'));
        self::assertFalse(ConstantTier::isEligible('PHP_VERSION'));
    }

    #[Test]
    public function lookupResolvesEligibleDefinedConstant(): void
    {
        if (!defined('_CT_ENGINE_TEST_OK')) {
            define('_CT_ENGINE_TEST_OK', 'yes');
        }

        self::assertSame('yes', ConstantTier::lookup('_CT_ENGINE_TEST_OK'));
    }

    #[Test]
    public function lookupReturnsNullForIneligibleKey(): void
    {
        self::assertNull(ConstantTier::lookup('TEST_KEY'));
        self::assertNull(ConstantTier::lookup('PHP_VERSION'));
    }

    #[Test]
    public function lookupReturnsNullForUndefinedEligibleKey(): void
    {
        self::assertNull(ConstantTier::lookup('_CT_ENGINE_UNDEFINED_XYZ'));
    }

    #[Test]
    public function lookupReturnsNullForNonStringConstantValue(): void
    {
        if (!defined('_CT_ENGINE_ARRAY_VALUE')) {
            define('_CT_ENGINE_ARRAY_VALUE', ['not', 'a', 'string']);
        }

        self::assertNull(ConstantTier::lookup('_CT_ENGINE_ARRAY_VALUE'));
    }

    // ── R-12: KEY_PATTERN must anchor with \z, not a bare $ ─────────────────

    #[Test]
    public function isEligibleRejectsAKeyWithATrailingNewline(): void
    {
        // PHP's '$' anchor also matches immediately before a single trailing
        // "\n" — '_ABC$' would (incorrectly) accept "_ABC\n". '\z' is the
        // strict end-of-string anchor that must be used instead.
        self::assertFalse(ConstantTier::isEligible("_ABC\n"));
    }

    #[Test]
    public function isEligibleStillAcceptsAKeyWithoutATrailingNewline(): void
    {
        self::assertTrue(ConstantTier::isEligible('_ABC'));
    }

    #[Test]
    public function isEligibleStillRejectsAKeyWithAnEmbeddedNewlineFollowedByMoreText(): void
    {
        self::assertFalse(ConstantTier::isEligible("_ABC\nX"));
    }

    #[Test]
    public function lookupRejectsATrailingNewlineEvenWhenSuchAConstantIsActuallyDefined(): void
    {
        // PHP genuinely allows define()-ing a constant name containing a
        // literal "\n" — proving the '\z' anchor rejects the KEY shape
        // itself, not merely that no such constant happens to exist.
        $name = '_CT_ENGINE_TRAILING_NEWLINE' . "\n";
        if (!defined($name)) {
            define($name, 'should-never-resolve');
        }

        self::assertFalse(ConstantTier::isEligible($name));
        self::assertNull(ConstantTier::lookup($name));
    }

    #[Test]
    public function translatorTAlsoRejectsATrailingNewlineLikeConstantTierDoes(): void
    {
        // ConstantTier delegates to Translator::t(); both regexes must be
        // anchored with \z identically (R-12).
        $name = '_TRANSLATOR_TRAILING_NEWLINE' . "\n";
        if (!defined($name)) {
            define($name, 'should-never-resolve');
        }

        self::assertSame($name, Translator::t($name), 'the \z anchor must reject the label before defined() is even consulted');
    }

    #[Test]
    public function translatorRecoversAUniqueModuleConstantKey(): void
    {
        if (!defined('_MI_KEYLOOKUP_UNIQUE')) {
            define('_MI_KEYLOOKUP_UNIQUE', 'Unique translated module label');
        }

        self::assertSame(
            '_MI_KEYLOOKUP_UNIQUE',
            Translator::keyFor('Unique translated module label', 'keylookup')
        );
    }

    #[Test]
    public function translatorPreservesALabelWhenReverseLookupIsAmbiguous(): void
    {
        if (!defined('_MI_KEYAMBIG_FIRST')) {
            define('_MI_KEYAMBIG_FIRST', 'Shared translated label');
        }
        if (!defined('_KEYAMBIG_MI_SECOND')) {
            define('_KEYAMBIG_MI_SECOND', 'Shared translated label');
        }

        self::assertSame(
            'Shared translated label',
            Translator::keyFor('Shared translated label', 'keyambig')
        );
    }
}
