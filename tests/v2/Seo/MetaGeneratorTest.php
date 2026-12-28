<?php

declare(strict_types=1);

namespace Xmf\Test\Seo;

use PHPUnit\Framework\TestCase;
use Xmf\Seo\MetaGenerator;

final class MetaGeneratorTest extends TestCase
{
    public function testGenerateTitle(): void
    {
        $gen = new MetaGenerator('My Page', 'Some content here');
        $this->assertSame('My Page', $gen->generateTitle());
    }

    public function testGenerateDescription(): void
    {
        $gen = new MetaGenerator('Title', 'This is some content for testing the description generation.');
        $desc = $gen->generateDescription();
        $this->assertLessThanOrEqual(160, mb_strlen($desc));
        $this->assertStringContainsString('content', $desc);
    }

    public function testGenerateDescriptionLong(): void
    {
        $longBody = str_repeat('word ', 100);
        $gen = new MetaGenerator('Title', $longBody);
        $desc = $gen->generateDescription(50);
        $this->assertLessThanOrEqual(50, mb_strlen($desc));
    }

    public function testGenerateDescriptionStripsHtml(): void
    {
        $gen = new MetaGenerator('Title', '<p>Hello <strong>world</strong></p>');
        $desc = $gen->generateDescription();
        $this->assertStringNotContainsString('<p>', $desc);
        $this->assertStringContainsString('Hello world', $desc);
    }

    public function testGenerateKeywords(): void
    {
        $gen = new MetaGenerator('Title', 'testing framework with multiple testing words repeated testing again');
        $keywords = $gen->generateKeywords(5);
        $this->assertIsArray($keywords);
        $this->assertLessThanOrEqual(5, count($keywords));
        $this->assertContains('testing', $keywords);
    }

    public function testApplyDoesNotThrow(): void
    {
        $gen = new MetaGenerator('Title', 'Body');
        $gen->apply();
        $this->assertTrue(true);
    }
}
