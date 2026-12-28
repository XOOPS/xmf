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
 * GD-based image transformer.
 *
 * Supports JPEG, PNG, GIF, WebP, and AVIF (when available).
 * Automatically detects format from file content via getimagesize().
 *
 * @tier     infrastructure
 * @requires PHP 8.4+ with ext-gd
 */
class GdTransformerDriver implements TransformerDriverInterface
{
    public function isAvailable(): bool
    {
        return extension_loaded('gd');
    }

    /**
     * @return array{width: int, height: int}|null
     */
    public function getDimensions(string $path): ?array
    {
        $info = @getimagesize($path);
        if ($info === false) {
            return null;
        }

        return ['width' => $info[0], 'height' => $info[1]];
    }

    /**
     * @return array{width: int, height: int}
     */
    public function resize(string $sourcePath, string $outputPath, int $maxWidth, int $maxHeight): array
    {
        $source = $this->loadImage($sourcePath);
        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);

        $ratio = min($maxWidth / $srcWidth, $maxHeight / $srcHeight);
        $newWidth = max(1, (int) round($srcWidth * $ratio));
        $newHeight = max(1, (int) round($srcHeight * $ratio));

        $dest = imagecreatetruecolor($newWidth, $newHeight);
        $this->preserveTransparency($source, $dest);
        imagecopyresampled($dest, $source, 0, 0, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);

        $this->saveImage($dest, $outputPath);
        unset($source, $dest);

        return ['width' => $newWidth, 'height' => $newHeight];
    }

    /**
     * @return array{width: int, height: int}
     */
    public function crop(
        string $sourcePath,
        string $outputPath,
        int $width,
        int $height,
        int $offsetX = 0,
        int $offsetY = 0,
    ): array {
        $source = $this->loadImage($sourcePath);
        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);

        // Center-crop if offsets are both 0
        if ($offsetX === 0 && $offsetY === 0) {
            $offsetX = (int) max(0, ($srcWidth - $width) / 2);
            $offsetY = (int) max(0, ($srcHeight - $height) / 2);
        }

        $cropWidth = max(1, min($width, $srcWidth - $offsetX));
        $cropHeight = max(1, min($height, $srcHeight - $offsetY));

        $dest = imagecreatetruecolor($cropWidth, $cropHeight);
        $this->preserveTransparency($source, $dest);
        imagecopyresampled($dest, $source, 0, 0, $offsetX, $offsetY, $cropWidth, $cropHeight, $cropWidth, $cropHeight);

        $this->saveImage($dest, $outputPath);
        unset($source, $dest);

        return ['width' => $cropWidth, 'height' => $cropHeight];
    }

    /**
     * @return array{width: int, height: int, orientation: int}
     */
    public function normalize(string $sourcePath, string $outputPath): array
    {
        $orientation = 1;

        // Read EXIF orientation (JPEG only, guarded by function_exists)
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            if ($exif !== false && isset($exif['Orientation'])) {
                /** @var int|string $rawOrientation */
                $rawOrientation = $exif['Orientation'];
                $orientation = (int) $rawOrientation;
            }
        }

        $source = $this->loadImage($sourcePath);

        if ($orientation > 1) {
            $source = $this->applyExifOrientation($source, $orientation);
        }

        $width = imagesx($source);
        $height = imagesy($source);

        // Re-save — this naturally strips EXIF metadata
        $this->saveImage($source, $outputPath);
        unset($source);

        return ['width' => $width, 'height' => $height, 'orientation' => $orientation];
    }

    /**
     * @return array{width: int, height: int, format: string}
     */
    public function convert(string $sourcePath, string $outputPath, string $format, int $quality = -1): array
    {
        $format = strtolower($format);

        if (!$this->isFormatSupported($format)) {
            throw new \RuntimeException("Image format '{$format}' is not supported by the GD driver");
        }

        $source = $this->loadImage($sourcePath);
        $width = imagesx($source);
        $height = imagesy($source);

        // Create truecolor copy to ensure consistent color handling
        $dest = imagecreatetruecolor($width, $height);
        $this->preserveTransparency($source, $dest);
        imagecopy($dest, $source, 0, 0, 0, 0, $width, $height);

        $this->saveImageAs($dest, $outputPath, $format, $quality);
        unset($source, $dest);

        return ['width' => $width, 'height' => $height, 'format' => $format];
    }

    public function isFormatSupported(string $format): bool
    {
        return match (strtolower($format)) {
            'jpeg', 'jpg', 'png', 'gif' => true,
            'webp' => function_exists('imagecreatefromwebp'),
            'avif' => function_exists('imagecreatefromavif'),
            default => false,
        };
    }

    /**
     * @return array{width: int, height: int}
     */
    public function watermark(
        string $sourcePath,
        string $outputPath,
        string $watermarkPath,
        string $position = 'bottom-right',
        int $opacity = 50,
    ): array {
        $source = $this->loadImage($sourcePath);
        $watermark = $this->loadImage($watermarkPath);

        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);
        $wmWidth = imagesx($watermark);
        $wmHeight = imagesy($watermark);

        [$destX, $destY] = $this->calculatePosition($srcWidth, $srcHeight, $wmWidth, $wmHeight, $position);

        imagecopymerge($source, $watermark, $destX, $destY, 0, 0, $wmWidth, $wmHeight, $opacity);

        $this->saveImage($source, $outputPath);
        unset($source, $watermark);

        return ['width' => $srcWidth, 'height' => $srcHeight];
    }

    /**
     * @return array{int, int}
     */
    private function calculatePosition(
        int $srcWidth,
        int $srcHeight,
        int $wmWidth,
        int $wmHeight,
        string $position,
    ): array {
        $margin = 10;

        return match ($position) {
            'top-left' => [$margin, $margin],
            'top-right' => [$srcWidth - $wmWidth - $margin, $margin],
            'bottom-left' => [$margin, $srcHeight - $wmHeight - $margin],
            'center' => [
                (int) (($srcWidth - $wmWidth) / 2),
                (int) (($srcHeight - $wmHeight) / 2),
            ],
            default => [$srcWidth - $wmWidth - $margin, $srcHeight - $wmHeight - $margin], // bottom-right
        };
    }

    private function loadImage(string $path): \GdImage
    {
        $info = @getimagesize($path);
        if ($info === false) {
            throw new \RuntimeException("Cannot read image: {$path}");
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            defined('IMAGETYPE_AVIF') ? IMAGETYPE_AVIF : -999 => @imagecreatefromavif($path),
            default => throw new \RuntimeException("Unsupported image type: {$info[2]}"),
        };

        if ($image === false) {
            throw new \RuntimeException("Failed to load image: {$path}");
        }

        return $image;
    }

    private function saveImage(\GdImage $image, string $path): void
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $format = match ($ext) {
            'jpg', 'jpeg' => 'jpeg',
            'png' => 'png',
            'gif' => 'gif',
            'webp' => 'webp',
            'avif' => 'avif',
            default => 'jpeg',
        };

        $this->saveImageAs($image, $path, $format);
    }

    private function saveImageAs(\GdImage $image, string $path, string $format, int $quality = -1): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new \RuntimeException("Cannot create directory: {$dir}");
        }

        $result = match ($format) {
            'jpeg', 'jpg' => imagejpeg($image, $path, $quality >= 0 ? $quality : 85),
            'png' => imagepng($image, $path, $quality >= 0 ? $quality : 6),
            'gif' => imagegif($image, $path),
            'webp' => imagewebp($image, $path, $quality >= 0 ? $quality : 80),
            'avif' => imageavif($image, $path, $quality >= 0 ? $quality : -1),
            default => throw new \RuntimeException("Cannot save image as format: {$format}"),
        };

        if (!$result) {
            throw new \RuntimeException("Failed to save image: {$path}");
        }
    }

    /**
     * Apply EXIF orientation correction to an image.
     *
     * EXIF orientation values 2-8 require rotation and/or flipping.
     */
    private function applyExifOrientation(\GdImage $image, int $orientation): \GdImage
    {
        $result = match ($orientation) {
            2 => $this->flipImage($image, IMG_FLIP_HORIZONTAL),
            3 => imagerotate($image, 180, 0),
            4 => $this->flipImage($image, IMG_FLIP_VERTICAL),
            5 => $this->flipImage(imagerotate($image, 270, 0) ?: $image, IMG_FLIP_HORIZONTAL),
            6 => imagerotate($image, 270, 0),
            7 => $this->flipImage(imagerotate($image, 90, 0) ?: $image, IMG_FLIP_HORIZONTAL),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $result ?: $image;
    }

    private function flipImage(\GdImage $image, int $mode): \GdImage
    {
        imageflip($image, $mode);

        return $image;
    }

    private function preserveTransparency(\GdImage $source, \GdImage $dest): void
    {
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        $transparent = imagecolorallocatealpha($dest, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($dest, 0, 0, imagesx($dest) - 1, imagesy($dest) - 1, $transparent);
        }
        imagealphablending($dest, true);
    }
}
