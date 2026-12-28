<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Media;

/**
 * High-level image transformation orchestrator.
 *
 * Delegates to a TransformerDriverInterface for actual operations.
 * Adds availability checks before each operation.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
class ImageTransformer
{
    public function __construct(
        private readonly TransformerDriverInterface $driver,
    ) {
    }

    /**
     * @return array{width: int, height: int}
     * @throws \RuntimeException if driver is not available
     */
    public function resize(string $sourcePath, string $outputPath, int $maxWidth, int $maxHeight): array
    {
        $this->ensureAvailable();

        return $this->driver->resize($sourcePath, $outputPath, $maxWidth, $maxHeight);
    }

    /**
     * @return array{width: int, height: int}
     * @throws \RuntimeException if driver is not available
     */
    public function crop(
        string $sourcePath,
        string $outputPath,
        int $width,
        int $height,
        int $offsetX = 0,
        int $offsetY = 0,
    ): array {
        $this->ensureAvailable();

        return $this->driver->crop($sourcePath, $outputPath, $width, $height, $offsetX, $offsetY);
    }

    /**
     * @return array{width: int, height: int}
     * @throws \RuntimeException if driver is not available
     */
    public function watermark(
        string $sourcePath,
        string $outputPath,
        string $watermarkPath,
        string $position = 'bottom-right',
        int $opacity = 50,
    ): array {
        $this->ensureAvailable();

        return $this->driver->watermark($sourcePath, $outputPath, $watermarkPath, $position, $opacity);
    }

    /**
     * @return array{width: int, height: int}|null
     */
    public function getDimensions(string $path): ?array
    {
        $this->ensureAvailable();

        return $this->driver->getDimensions($path);
    }

    /**
     * Fix EXIF orientation and strip metadata.
     *
     * @return array{width: int, height: int, orientation: int}
     * @throws \RuntimeException if driver is not available
     */
    public function normalize(string $sourcePath, string $outputPath): array
    {
        $this->ensureAvailable();

        return $this->driver->normalize($sourcePath, $outputPath);
    }

    /**
     * Convert an image to a different format.
     *
     * @return array{width: int, height: int, format: string}
     * @throws \RuntimeException if driver is not available or format unsupported
     */
    public function convert(string $sourcePath, string $outputPath, string $format, int $quality = -1): array
    {
        $this->ensureAvailable();

        return $this->driver->convert($sourcePath, $outputPath, $format, $quality);
    }

    /**
     * Check whether the given image format is supported.
     *
     * @throws \RuntimeException if driver is not available
     */
    public function isFormatSupported(string $format): bool
    {
        $this->ensureAvailable();

        return $this->driver->isFormatSupported($format);
    }

    public function isAvailable(): bool
    {
        return $this->driver->isAvailable();
    }

    private function ensureAvailable(): void
    {
        if (!$this->driver->isAvailable()) {
            throw new \RuntimeException(
                'Image transformer driver (' . $this->driver::class . ') is not available'
            );
        }
    }
}
