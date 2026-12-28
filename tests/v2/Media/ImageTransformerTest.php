<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\TestCase;
use Xmf\Media\ImageTransformer;
use Xmf\Media\TransformerDriverInterface;

final class ImageTransformerTest extends TestCase
{
    private SpyTransformerDriver $spy;
    private ImageTransformer $transformer;

    protected function setUp(): void
    {
        $this->spy = new SpyTransformerDriver();
        $this->transformer = new ImageTransformer($this->spy);
    }

    public function testResizeDelegatesToDriver(): void
    {
        $result = $this->transformer->resize('/src.jpg', '/out.jpg', 200, 100);

        $this->assertSame(['width' => 200, 'height' => 100], $result);
        $this->assertSame('resize', $this->spy->lastCall);
    }

    public function testCropDelegatesToDriver(): void
    {
        $result = $this->transformer->crop('/src.jpg', '/out.jpg', 100, 100, 10, 20);

        $this->assertSame(['width' => 100, 'height' => 100], $result);
        $this->assertSame('crop', $this->spy->lastCall);
    }

    public function testWatermarkDelegatesToDriver(): void
    {
        $result = $this->transformer->watermark('/src.jpg', '/out.jpg', '/wm.png', 'center', 75);

        $this->assertSame(['width' => 800, 'height' => 600], $result);
        $this->assertSame('watermark', $this->spy->lastCall);
    }

    public function testGetDimensionsDelegatesToDriver(): void
    {
        $result = $this->transformer->getDimensions('/src.jpg');

        $this->assertSame(['width' => 800, 'height' => 600], $result);
        $this->assertSame('getDimensions', $this->spy->lastCall);
    }

    public function testIsAvailableDelegatesToDriver(): void
    {
        $this->assertTrue($this->transformer->isAvailable());
    }

    public function testThrowsWhenDriverNotAvailable(): void
    {
        $this->spy->available = false;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not available');

        $this->transformer->resize('/src.jpg', '/out.jpg', 200, 100);
    }

    public function testNormalizeDelegatesToDriver(): void
    {
        $result = $this->transformer->normalize('/src.jpg', '/out.jpg');

        $this->assertSame(['width' => 800, 'height' => 600, 'orientation' => 1], $result);
        $this->assertSame('normalize', $this->spy->lastCall);
    }

    public function testConvertDelegatesToDriver(): void
    {
        $result = $this->transformer->convert('/src.jpg', '/out.webp', 'webp', 80);

        $this->assertSame(['width' => 800, 'height' => 600, 'format' => 'webp'], $result);
        $this->assertSame('convert', $this->spy->lastCall);
    }

    public function testIsFormatSupportedDelegatesToDriver(): void
    {
        $this->assertTrue($this->transformer->isFormatSupported('jpeg'));
        $this->assertFalse($this->transformer->isFormatSupported('bmp'));
    }

    public function testEnsureAvailableOnEachOperation(): void
    {
        $this->spy->available = false;

        // Test each operation throws when unavailable
        $operations = [
            fn () => $this->transformer->resize('/a', '/b', 1, 1),
            fn () => $this->transformer->crop('/a', '/b', 1, 1),
            fn () => $this->transformer->watermark('/a', '/b', '/c'),
            fn () => $this->transformer->getDimensions('/a'),
            fn () => $this->transformer->normalize('/a', '/b'),
            fn () => $this->transformer->convert('/a', '/b', 'webp'),
            fn () => $this->transformer->isFormatSupported('webp'),
        ];

        foreach ($operations as $op) {
            try {
                $op();
                $this->fail('Expected RuntimeException');
            } catch (\RuntimeException) {
                // Expected
            }
        }

        $this->assertTrue(true); // All threw
    }
}

/**
 * Spy implementation of TransformerDriverInterface for testing.
 */
class SpyTransformerDriver implements TransformerDriverInterface
{
    public bool $available = true;
    public string $lastCall = '';

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function getDimensions(string $path): ?array
    {
        $this->lastCall = 'getDimensions';
        return ['width' => 800, 'height' => 600];
    }

    public function resize(string $sourcePath, string $outputPath, int $maxWidth, int $maxHeight): array
    {
        $this->lastCall = 'resize';
        return ['width' => $maxWidth, 'height' => $maxHeight];
    }

    public function crop(
        string $sourcePath,
        string $outputPath,
        int $width,
        int $height,
        int $offsetX = 0,
        int $offsetY = 0,
    ): array {
        $this->lastCall = 'crop';
        return ['width' => $width, 'height' => $height];
    }

    public function watermark(
        string $sourcePath,
        string $outputPath,
        string $watermarkPath,
        string $position = 'bottom-right',
        int $opacity = 50,
    ): array {
        $this->lastCall = 'watermark';
        return ['width' => 800, 'height' => 600];
    }

    public function normalize(string $sourcePath, string $outputPath): array
    {
        $this->lastCall = 'normalize';
        return ['width' => 800, 'height' => 600, 'orientation' => 1];
    }

    public function convert(string $sourcePath, string $outputPath, string $format, int $quality = -1): array
    {
        $this->lastCall = 'convert';
        return ['width' => 800, 'height' => 600, 'format' => $format];
    }

    public function isFormatSupported(string $format): bool
    {
        return in_array($format, ['jpeg', 'jpg', 'png', 'gif', 'webp'], true);
    }
}
