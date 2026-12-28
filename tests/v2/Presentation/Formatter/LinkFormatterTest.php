<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Formatter;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Formatter\LinkFormatter;
use Xmf\Presentation\FormatterInterface;

final class LinkFormatterTest extends TestCase
{
    public function testImplementsFormatterInterface(): void
    {
        $fmt = new LinkFormatter('view.php?id={id}');
        self::assertInstanceOf(FormatterInterface::class, $fmt);
    }

    public function testReplacesIdPlaceholder(): void
    {
        $fmt = new LinkFormatter('post.php?op=view&id={id}');

        $result = $fmt->format('Hello World', ['id' => 42]);

        self::assertSame(['post.php?op=view&id=42', 'Hello World'], [$result->url, $result->text]);
    }

    public function testReplacesValuePlaceholder(): void
    {
        $fmt = new LinkFormatter('mailto:{value}');

        $result = $fmt->format('test@example.com', []);

        self::assertSame(['mailto:test%40example.com', 'test@example.com'], [$result->url, $result->text]);
    }

    public function testCustomIdField(): void
    {
        $fmt = new LinkFormatter('view.php?id={id}', 'post_id');

        $result = $fmt->format('Title', ['post_id' => 99]);

        self::assertSame('view.php?id=99', $result->url);
    }
}
