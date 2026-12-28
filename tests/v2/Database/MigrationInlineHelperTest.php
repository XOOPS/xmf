<?php

declare(strict_types=1);

namespace Xmf\Test\Database;

use PHPUnit\Framework\TestCase;
use Xmf\Database\MigrationInlineHelper;
use Xmf\Service\PureServiceInterface;

/**
 * Tests for MigrationInlineHelper — includes hash-anchor tests for replay determinism.
 */
final class MigrationInlineHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // PureServiceInterface contract
    // ------------------------------------------------------------------

    public function testImplementsPureServiceInterface(): void
    {
        $this->assertInstanceOf(PureServiceInterface::class, new MigrationInlineHelper());
    }

    // ------------------------------------------------------------------
    // slugV1 — hash-anchor tests (hardcoded expected outputs)
    // ------------------------------------------------------------------

    public function testSlugV1BasicTitle(): void
    {
        $this->assertSame('hello-world', MigrationInlineHelper::slugV1('Hello World'));
    }

    public function testSlugV1WithSpecialCharacters(): void
    {
        $this->assertSame('my-blog-post-2024', MigrationInlineHelper::slugV1('My Blog Post! @2024'));
    }

    public function testSlugV1CollapsesHyphens(): void
    {
        $this->assertSame('foo-bar', MigrationInlineHelper::slugV1('foo---bar'));
    }

    public function testSlugV1TrimsHyphens(): void
    {
        $this->assertSame('hello', MigrationInlineHelper::slugV1('--hello--'));
    }

    public function testSlugV1EmptyString(): void
    {
        $this->assertSame('', MigrationInlineHelper::slugV1(''));
    }

    public function testSlugV1WhitespaceOnly(): void
    {
        $this->assertSame('', MigrationInlineHelper::slugV1('   '));
    }

    public function testSlugV1Uppercase(): void
    {
        $this->assertSame('all-caps', MigrationInlineHelper::slugV1('ALL CAPS'));
    }

    // ------------------------------------------------------------------
    // normalizeUtf8V1
    // ------------------------------------------------------------------

    public function testNormalizeUtf8V1StripNullBytes(): void
    {
        $this->assertSame('hello', MigrationInlineHelper::normalizeUtf8V1("hel\0lo"));
    }

    public function testNormalizeUtf8V1EmptyString(): void
    {
        $this->assertSame('', MigrationInlineHelper::normalizeUtf8V1(''));
    }

    public function testNormalizeUtf8V1AsciiPassthrough(): void
    {
        $this->assertSame('hello world', MigrationInlineHelper::normalizeUtf8V1('hello world'));
    }

    public function testNormalizeUtf8V1UnicodeNormalization(): void
    {
        if (!class_exists(\Normalizer::class)) {
            $this->markTestSkipped('intl extension not available');
        }

        // e followed by combining acute accent (\u0301) → NFC form: é (\u00E9)
        $decomposed = "e\u{0301}";
        $result = MigrationInlineHelper::normalizeUtf8V1($decomposed);
        $this->assertSame("\u{00E9}", $result);
    }

    // ------------------------------------------------------------------
    // normalizePhoneV1
    // ------------------------------------------------------------------

    public function testNormalizePhoneV1WithFormatting(): void
    {
        $this->assertSame('+60123456789', MigrationInlineHelper::normalizePhoneV1('+60-123-456-789'));
    }

    public function testNormalizePhoneV1WithSpaces(): void
    {
        $this->assertSame('1234567890', MigrationInlineHelper::normalizePhoneV1('(123) 456-7890'));
    }

    public function testNormalizePhoneV1EmptyString(): void
    {
        $this->assertSame('', MigrationInlineHelper::normalizePhoneV1(''));
    }

    public function testNormalizePhoneV1DigitsOnly(): void
    {
        $this->assertSame('12345', MigrationInlineHelper::normalizePhoneV1('12345'));
    }

    public function testNormalizePhoneV1LeadingPlus(): void
    {
        $this->assertSame('+44123', MigrationInlineHelper::normalizePhoneV1('+44 123'));
    }

    // ------------------------------------------------------------------
    // transformJsonFieldV1
    // ------------------------------------------------------------------

    public function testTransformJsonFieldV1AppliesTransform(): void
    {
        $json = '{"name":"old"}';
        $result = MigrationInlineHelper::transformJsonFieldV1($json, function (mixed $data): mixed {
            $data['name'] = 'new';
            return $data;
        });
        $this->assertSame('{"name":"new"}', $result);
    }

    public function testTransformJsonFieldV1MalformedJsonReturnsOriginal(): void
    {
        $json = 'not valid json{';
        $result = MigrationInlineHelper::transformJsonFieldV1($json, fn($d) => $d);
        $this->assertSame($json, $result);
    }

    public function testTransformJsonFieldV1EmptyObject(): void
    {
        $json = '{}';
        $result = MigrationInlineHelper::transformJsonFieldV1($json, function (mixed $data): mixed {
            $data['added'] = true;
            return $data;
        });
        $this->assertSame('{"added":true}', $result);
    }

    public function testTransformJsonFieldV1PreservesUnicode(): void
    {
        $json = '{"name":"日本語"}';
        $result = MigrationInlineHelper::transformJsonFieldV1($json, fn($d) => $d);
        $this->assertSame('{"name":"日本語"}', $result);
    }
}
