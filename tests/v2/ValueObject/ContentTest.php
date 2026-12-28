<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\Content;

#[CoversClass(Content::class)]
final class ContentTest extends TestCase
{
    #[Test]
    public function constructWithDefaults(): void
    {
        $content = new Content('<p>Hello</p>');
        self::assertSame('<p>Hello</p>', $content->value);
        self::assertSame('html', $content->format);
    }

    #[Test]
    public function constructWithCustomFormat(): void
    {
        $content = new Content('# Heading', 'markdown');
        self::assertSame('markdown', $content->format);
        self::assertSame('markdown', $content->getFormat());
    }

    #[Test]
    public function fromStringFactory(): void
    {
        $content = Content::fromString('text', 'plain');
        self::assertSame('text', $content->value);
        self::assertSame('plain', $content->format);
    }

    #[Test]
    public function wordCountStripsHtml(): void
    {
        $content = new Content('<p>The quick <strong>brown</strong> fox jumps.</p>');
        self::assertSame(5, $content->wordCount());
    }

    #[Test]
    public function wordCountReturnsZeroForEmpty(): void
    {
        $content = new Content('');
        self::assertSame(0, $content->wordCount());
    }

    #[Test]
    public function wordCountReturnsZeroForHtmlOnly(): void
    {
        $content = new Content('<br/><hr/>');
        self::assertSame(0, $content->wordCount());
    }

    #[Test]
    public function readingTimeMinutes(): void
    {
        // 400 words at 200 wpm = 2 minutes
        $words = implode(' ', array_fill(0, 400, 'word'));
        $content = new Content($words, 'plain');
        self::assertSame(2, $content->readingTimeMinutes(200));
    }

    #[Test]
    public function readingTimeMinutesRoundsUp(): void
    {
        // 201 words at 200 wpm = ceil(1.005) = 2 minutes
        $words = implode(' ', array_fill(0, 201, 'word'));
        $content = new Content($words, 'plain');
        self::assertSame(2, $content->readingTimeMinutes(200));
    }

    #[Test]
    public function readingTimeMinutesReturnsZeroForEmpty(): void
    {
        $content = new Content('');
        self::assertSame(0, $content->readingTimeMinutes());
    }

    #[Test]
    public function readingTimeMinutesMinimumOne(): void
    {
        $content = new Content('one');
        self::assertSame(1, $content->readingTimeMinutes());
    }

    #[Test]
    public function excerptTruncatesPlainText(): void
    {
        $content = new Content('<p>This is a very long paragraph with HTML tags.</p>');
        $excerpt = $content->excerpt(20, '...');
        self::assertStringNotContainsString('<p>', $excerpt);
        self::assertSame('This is a very long ...', $excerpt);
    }

    #[Test]
    public function excerptReturnsFullWhenShort(): void
    {
        $content = new Content('<b>Short</b>');
        self::assertSame('Short', $content->excerpt(100));
    }

    #[Test]
    public function toPlainTextStripsAllTags(): void
    {
        $content = new Content('<h1>Title</h1><p>Body <a href="#">link</a></p>');
        self::assertSame('TitleBody link', $content->toPlainText());
    }

    #[Test]
    public function lengthReturnsRawLength(): void
    {
        $content = new Content('<p>Hi</p>');
        self::assertSame(9, $content->length());
    }

    #[Test]
    public function isEmptyChecksTrimedValue(): void
    {
        self::assertTrue((new Content(''))->isEmpty());
        self::assertTrue((new Content('   '))->isEmpty());
        self::assertFalse((new Content('a'))->isEmpty());
    }

    #[Test]
    public function equalsComparesBothValueAndFormat(): void
    {
        $a = new Content('text', 'html');
        $b = new Content('text', 'html');
        $c = new Content('text', 'plain');
        $d = new Content('other', 'html');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
        self::assertFalse($a->equals($d));
    }

    #[Test]
    public function toStringReturnsRawValue(): void
    {
        $content = new Content('<p>Hello</p>');
        self::assertSame('<p>Hello</p>', (string) $content);
    }

    #[Test]
    public function jsonSerializeReturnsArray(): void
    {
        $content = new Content('body', 'markdown');
        $json = json_encode($content);
        self::assertNotFalse($json);
        $decoded = json_decode($json, true);
        self::assertSame(['value' => 'body', 'format' => 'markdown'], $decoded);
    }
}
