<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Xmf\Media\GdTransformerDriver;

#[RequiresPhpExtension('gd')]
final class GdTransformerDriverTest extends TestCase
{
    private GdTransformerDriver $driver;
    private string $tempDir;

    protected function setUp(): void
    {
        $this->driver = new GdTransformerDriver();
        $this->tempDir = sys_get_temp_dir() . '/xmf_gd_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempDir);
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }

    private function createTestImage(int $width = 200, int $height = 150, string $filename = 'test.png'): string
    {
        $img = imagecreatetruecolor($width, $height);
        $this->assertNotFalse($img);
        $red = imagecolorallocate($img, 255, 0, 0);
        $this->assertNotFalse($red);
        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $red);
        $path = $this->tempDir . DIRECTORY_SEPARATOR . $filename;
        imagepng($img, $path);
        imagedestroy($img);
        return $path;
    }

    public function testIsAvailable(): void
    {
        $this->assertTrue($this->driver->isAvailable());
    }

    public function testGetDimensions(): void
    {
        $source = $this->createTestImage(320, 240);

        $dims = $this->driver->getDimensions($source);

        $this->assertNotNull($dims);
        $this->assertSame(320, $dims['width']);
        $this->assertSame(240, $dims['height']);
    }

    public function testGetDimensionsReturnsNullForInvalidFile(): void
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'notanimage.txt';
        file_put_contents($path, 'not an image');

        $this->assertNull($this->driver->getDimensions($path));
    }

    public function testResize(): void
    {
        $source = $this->createTestImage(400, 300);
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'resized.png';

        $result = $this->driver->resize($source, $output, 200, 200);

        $this->assertFileExists($output);
        $this->assertSame(200, $result['width']);
        $this->assertSame(150, $result['height']); // Maintains aspect ratio
    }

    public function testResizeCreatesOutputDirectory(): void
    {
        $source = $this->createTestImage(100, 100);
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'sub' . DIRECTORY_SEPARATOR . 'resized.png';

        $result = $this->driver->resize($source, $output, 50, 50);

        $this->assertFileExists($output);
        $this->assertSame(50, $result['width']);
        $this->assertSame(50, $result['height']);
    }

    public function testCrop(): void
    {
        $source = $this->createTestImage(400, 300);
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'cropped.png';

        $result = $this->driver->crop($source, $output, 100, 100);

        $this->assertFileExists($output);
        $this->assertSame(100, $result['width']);
        $this->assertSame(100, $result['height']);
    }

    public function testCropWithOffsets(): void
    {
        $source = $this->createTestImage(400, 300);
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'cropped_offset.png';

        $result = $this->driver->crop($source, $output, 100, 100, 50, 50);

        $this->assertFileExists($output);
        $this->assertSame(100, $result['width']);
        $this->assertSame(100, $result['height']);
    }

    public function testWatermark(): void
    {
        $source = $this->createTestImage(400, 300, 'source.png');
        $watermark = $this->createTestImage(50, 50, 'watermark.png');
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'watermarked.png';

        $result = $this->driver->watermark($source, $output, $watermark);

        $this->assertFileExists($output);
        $this->assertSame(400, $result['width']);
        $this->assertSame(300, $result['height']);
    }

    public function testResizeJpeg(): void
    {
        // Create a JPEG test image
        $img = imagecreatetruecolor(200, 150);
        $this->assertNotFalse($img);
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'test.jpg';
        imagejpeg($img, $path, 90);
        imagedestroy($img);

        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'resized.jpg';
        $result = $this->driver->resize($path, $output, 100, 100);

        $this->assertFileExists($output);
        $this->assertSame(100, $result['width']);
        $this->assertSame(75, $result['height']);
    }

    public function testLoadImageThrowsForUnsupportedFormat(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot read image');

        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'fake.bmp';
        file_put_contents($path, 'not a valid image');

        $this->driver->resize($path, $this->tempDir . DIRECTORY_SEPARATOR . 'out.bmp', 100, 100);
    }

    // ----------------------------------------------------------------
    // normalize()
    // ----------------------------------------------------------------

    public function testNormalizeReturnsCorrectDimensions(): void
    {
        $source = $this->createTestImage(300, 200, 'normalize_src.png');
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'normalized.png';

        $result = $this->driver->normalize($source, $output);

        $this->assertFileExists($output);
        $this->assertSame(300, $result['width']);
        $this->assertSame(200, $result['height']);
        $this->assertSame(1, $result['orientation']); // No EXIF in PNG
    }

    public function testNormalizeInPlace(): void
    {
        $source = $this->createTestImage(100, 80, 'inplace.png');

        $result = $this->driver->normalize($source, $source);

        $this->assertFileExists($source);
        $this->assertSame(100, $result['width']);
        $this->assertSame(80, $result['height']);
    }

    public function testNormalizeStripsExifOnJpeg(): void
    {
        // Create a JPEG (no actual EXIF, but validates the code path)
        $img = imagecreatetruecolor(120, 90);
        $this->assertNotFalse($img);
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'exif_test.jpg';
        imagejpeg($img, $path, 90);
        imagedestroy($img);

        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'exif_stripped.jpg';
        $result = $this->driver->normalize($path, $output);

        $this->assertFileExists($output);
        $this->assertSame(120, $result['width']);
        $this->assertSame(90, $result['height']);
    }

    // ----------------------------------------------------------------
    // convert()
    // ----------------------------------------------------------------

    public function testConvertPngToJpeg(): void
    {
        $source = $this->createTestImage(200, 150, 'convert_src.png');
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'converted.jpg';

        $result = $this->driver->convert($source, $output, 'jpeg', 75);

        $this->assertFileExists($output);
        $this->assertSame(200, $result['width']);
        $this->assertSame(150, $result['height']);
        $this->assertSame('jpeg', $result['format']);

        // Verify it's actually JPEG
        $info = getimagesize($output);
        $this->assertNotFalse($info);
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
    }

    public function testConvertJpegToPng(): void
    {
        $img = imagecreatetruecolor(100, 80);
        $this->assertNotFalse($img);
        $source = $this->tempDir . DIRECTORY_SEPARATOR . 'src.jpg';
        imagejpeg($img, $source, 90);
        imagedestroy($img);

        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'converted.png';
        $result = $this->driver->convert($source, $output, 'png');

        $this->assertFileExists($output);
        $this->assertSame('png', $result['format']);

        $info = getimagesize($output);
        $this->assertNotFalse($info);
        $this->assertSame(IMAGETYPE_PNG, $info[2]);
    }

    public function testConvertToWebp(): void
    {
        if (!function_exists('imagecreatefromwebp')) {
            $this->markTestSkipped('WebP support not available');
        }

        $source = $this->createTestImage(150, 100, 'webp_src.png');
        $output = $this->tempDir . DIRECTORY_SEPARATOR . 'converted.webp';

        $result = $this->driver->convert($source, $output, 'webp', 80);

        $this->assertFileExists($output);
        $this->assertSame('webp', $result['format']);
    }

    public function testConvertThrowsForUnsupportedFormat(): void
    {
        $source = $this->createTestImage(100, 80, 'unsupported.png');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not supported');

        $this->driver->convert($source, $this->tempDir . DIRECTORY_SEPARATOR . 'out.bmp', 'bmp');
    }

    // ----------------------------------------------------------------
    // isFormatSupported()
    // ----------------------------------------------------------------

    public function testIsFormatSupportedForCommonFormats(): void
    {
        $this->assertTrue($this->driver->isFormatSupported('jpeg'));
        $this->assertTrue($this->driver->isFormatSupported('jpg'));
        $this->assertTrue($this->driver->isFormatSupported('png'));
        $this->assertTrue($this->driver->isFormatSupported('gif'));
    }

    public function testIsFormatSupportedCaseInsensitive(): void
    {
        $this->assertTrue($this->driver->isFormatSupported('JPEG'));
        $this->assertTrue($this->driver->isFormatSupported('Png'));
    }

    public function testIsFormatSupportedReturnsFalseForUnknown(): void
    {
        $this->assertFalse($this->driver->isFormatSupported('bmp'));
        $this->assertFalse($this->driver->isFormatSupported('tiff'));
        $this->assertFalse($this->driver->isFormatSupported('svg'));
    }

    public function testWebpSupportMatchesGdCapability(): void
    {
        $expected = function_exists('imagecreatefromwebp');
        $this->assertSame($expected, $this->driver->isFormatSupported('webp'));
    }

    public function testAvifSupportMatchesGdCapability(): void
    {
        $expected = function_exists('imagecreatefromavif');
        $this->assertSame($expected, $this->driver->isFormatSupported('avif'));
    }
}
