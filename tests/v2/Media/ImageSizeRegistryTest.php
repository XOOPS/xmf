<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\TestCase;
use Xmf\Media\ImageSizeConfig;
use Xmf\Media\ImageSizeRegistry;

final class ImageSizeRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        ImageSizeRegistry::getInstance()->clear();
    }

    protected function tearDown(): void
    {
        ImageSizeRegistry::getInstance()->clear();
    }

    // ----------------------------------------------------------------
    // ImageSizeConfig value object
    // ----------------------------------------------------------------

    public function testConfigConstructsWithDefaults(): void
    {
        $config = new ImageSizeConfig('card', 400);

        $this->assertSame('card', $config->name);
        $this->assertSame(400, $config->width);
        $this->assertNull($config->height);
        $this->assertSame('fit', $config->mode);
        $this->assertNull($config->quality);
        $this->assertNull($config->format);
    }

    public function testConfigConstructsWithAllParams(): void
    {
        $config = new ImageSizeConfig('hero', 1200, 600, 'crop', 85, 'webp');

        $this->assertSame('hero', $config->name);
        $this->assertSame(1200, $config->width);
        $this->assertSame(600, $config->height);
        $this->assertSame('crop', $config->mode);
        $this->assertSame(85, $config->quality);
        $this->assertSame('webp', $config->format);
    }

    public function testConfigRejectsEmptyName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('name must not be empty');

        new ImageSizeConfig('', 400);
    }

    public function testConfigRejectsZeroWidth(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('width must be at least 1');

        new ImageSizeConfig('card', 0);
    }

    public function testConfigRejectsNegativeWidth(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ImageSizeConfig('card', -100);
    }

    public function testConfigRejectsZeroHeight(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('height must be at least 1');

        new ImageSizeConfig('card', 400, 0);
    }

    public function testConfigRejectsInvalidMode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("must be 'fit' or 'crop'");

        new ImageSizeConfig('card', 400, 300, 'stretch');
    }

    // ----------------------------------------------------------------
    // Registry singleton
    // ----------------------------------------------------------------

    public function testGetInstanceReturnsSameInstance(): void
    {
        $a = ImageSizeRegistry::getInstance();
        $b = ImageSizeRegistry::getInstance();

        $this->assertSame($a, $b);
    }

    // ----------------------------------------------------------------
    // register / get / has / names
    // ----------------------------------------------------------------

    public function testRegisterAndGet(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $config = new ImageSizeConfig('card', 400, 300, 'crop');

        $registry->register($config);

        $retrieved = $registry->get('card');
        $this->assertSame($config, $retrieved);
    }

    public function testGetReturnsNullForUnregistered(): void
    {
        $this->assertNull(ImageSizeRegistry::getInstance()->get('unknown'));
    }

    public function testHasReturnsTrueForRegistered(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->register(new ImageSizeConfig('thumb', 150));

        $this->assertTrue($registry->has('thumb'));
    }

    public function testHasReturnsFalseForUnregistered(): void
    {
        $this->assertFalse(ImageSizeRegistry::getInstance()->has('missing'));
    }

    public function testNamesReturnsAllRegisteredNames(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->register(new ImageSizeConfig('card', 400, 300));
        $registry->register(new ImageSizeConfig('hero', 1200));
        $registry->register(new ImageSizeConfig('thumb', 150, 150));

        $names = $registry->names();

        $this->assertSame(['card', 'hero', 'thumb'], $names);
    }

    public function testNamesReturnsEmptyArrayWhenEmpty(): void
    {
        $this->assertSame([], ImageSizeRegistry::getInstance()->names());
    }

    public function testRegisterThrowsForDuplicateName(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->register(new ImageSizeConfig('card', 400, 300));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("already registered");

        $registry->register(new ImageSizeConfig('card', 200, 150));
    }

    // ----------------------------------------------------------------
    // clear()
    // ----------------------------------------------------------------

    public function testClearRemovesAllSizes(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->register(new ImageSizeConfig('a', 100));
        $registry->register(new ImageSizeConfig('b', 200));

        $registry->clear();

        $this->assertSame([], $registry->names());
        $this->assertFalse($registry->has('a'));
        $this->assertFalse($registry->has('b'));
    }

    public function testClearAllowsReRegistration(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->register(new ImageSizeConfig('card', 400, 300));

        $registry->clear();

        // Should not throw
        $registry->register(new ImageSizeConfig('card', 200, 150));
        $this->assertSame(200, $registry->get('card')?->width);
    }
}
