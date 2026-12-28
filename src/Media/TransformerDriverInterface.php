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
 * Contract for image transformation drivers.
 *
 * GdTransformerDriver is the default implementation.
 * The interface enables testing with a spy/null driver.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
interface TransformerDriverInterface
{
    /**
     * Resize an image to fit within the given dimensions (maintains aspect ratio).
     *
     * @param string $sourcePath  Absolute path to source image
     * @param string $outputPath  Absolute path for output image
     * @param int    $maxWidth    Maximum width in pixels
     * @param int    $maxHeight   Maximum height in pixels
     * @return array{width: int, height: int} Actual dimensions of the output
     */
    public function resize(string $sourcePath, string $outputPath, int $maxWidth, int $maxHeight): array;

    /**
     * Crop an image to exact dimensions.
     *
     * @param string $sourcePath Absolute path to source image
     * @param string $outputPath Absolute path for output image
     * @param int    $width      Target width in pixels
     * @param int    $height     Target height in pixels
     * @param int    $offsetX    Crop offset from left (0 = center-calculated)
     * @param int    $offsetY    Crop offset from top (0 = center-calculated)
     * @return array{width: int, height: int} Actual dimensions of the output
     */
    public function crop(
        string $sourcePath,
        string $outputPath,
        int $width,
        int $height,
        int $offsetX = 0,
        int $offsetY = 0,
    ): array;

    /**
     * Overlay a watermark image onto the source image.
     *
     * @param string $sourcePath    Absolute path to source image
     * @param string $outputPath    Absolute path for output image
     * @param string $watermarkPath Absolute path to watermark image
     * @param string $position      Position: 'center', 'bottom-right', 'bottom-left', 'top-right', 'top-left'
     * @param int    $opacity       Watermark opacity 0-100
     * @return array{width: int, height: int} Dimensions of the output
     */
    public function watermark(
        string $sourcePath,
        string $outputPath,
        string $watermarkPath,
        string $position = 'bottom-right',
        int $opacity = 50,
    ): array;

    /**
     * Get the dimensions of an image file.
     *
     * @return array{width: int, height: int}|null Null if not a valid image
     */
    public function getDimensions(string $path): ?array;

    /**
     * Fix EXIF orientation and strip metadata.
     *
     * Reads EXIF orientation tag, applies the necessary rotation/flip,
     * re-saves the image (which naturally strips EXIF metadata).
     *
     * @param string $sourcePath Absolute path to source image
     * @param string $outputPath Absolute path for output image (may be same as source for in-place)
     * @return array{width: int, height: int, orientation: int} Corrected dimensions and original EXIF orientation
     */
    public function normalize(string $sourcePath, string $outputPath): array;

    /**
     * Convert an image to a different format.
     *
     * @param string $sourcePath Absolute path to source image
     * @param string $outputPath Absolute path for output image
     * @param string $format     Target format: 'jpeg', 'png', 'gif', 'webp', 'avif'
     * @param int    $quality    Output quality (-1 = driver default)
     * @return array{width: int, height: int, format: string} Dimensions and actual output format
     * @throws \RuntimeException if the target format is not supported
     */
    public function convert(string $sourcePath, string $outputPath, string $format, int $quality = -1): array;

    /**
     * Check whether the given image format is supported by this driver.
     *
     * @param string $format Format name: 'jpeg', 'png', 'gif', 'webp', 'avif'
     */
    public function isFormatSupported(string $format): bool;

    /**
     * Check whether this driver is available in the current environment.
     */
    public function isAvailable(): bool;
}
