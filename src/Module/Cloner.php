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

namespace Xmf\Module;

/**
 * Module cloner — recursively copies a module directory to a new location,
 * replacing all occurrences of the source dirname with the target dirname
 * in three case variants (lowercase, UPPERCASE, Ucfirst).
 *
 * Binary files (images, fonts, archives) are copied without text replacement.
 *
 * Usage:
 *   $cloner = new Cloner('/path/to/modules/source', 'source', 'target');
 *   $cloner->clone();
 *   $cloner->createLogo();
 *
 * @tier extended
 */
final class Cloner
{
    /** File extensions treated as binary (copied without text replacement). */
    private const BINARY_EXTENSIONS = [
        'jpeg', 'jpg', 'gif', 'png', 'webp', 'bmp', 'ico', 'svg',
        'zip', 'gz', 'tar', 'rar', '7z',
        'ttf', 'woff', 'woff2', 'eot', 'otf',
        'pdf', 'doc', 'docx', 'xls', 'xlsx',
    ];

    /** @var list<string> Search patterns [lowercase, UPPERCASE, Ucfirst] */
    private readonly array $searchPatterns;

    /** @var list<string> Replacement values [lowercase, UPPERCASE, Ucfirst] */
    private readonly array $replacePatterns;

    /** Target directory path (derived from source path + target name). */
    private readonly string $targetDir;

    /**
     * @param string $sourceDir  Absolute path to the source module directory
     * @param string $sourceName Source module dirname (e.g., 'xmfblog')
     * @param string $targetName Target module dirname (e.g., 'newblog')
     */
    public function __construct(
        private readonly string $sourceDir,
        string $sourceName,
        private readonly string $targetName,
    ) {
        $this->searchPatterns = [
            mb_strtolower($sourceName),
            mb_strtoupper($sourceName),
            ucfirst(mb_strtolower($sourceName)),
        ];
        $this->replacePatterns = [
            mb_strtolower($targetName),
            mb_strtoupper($targetName),
            ucfirst(mb_strtolower($targetName)),
        ];

        // Target directory is sibling of source with new name
        $this->targetDir = dirname($sourceDir) . '/' . mb_strtolower($targetName);
    }

    /**
     * Recursively clone the source module directory.
     *
     * @throws \RuntimeException if a directory cannot be created
     */
    public function clone(): void
    {
        $this->cloneRecursive($this->sourceDir);
    }

    /**
     * Generate a new logo PNG for the cloned module by writing the target
     * dirname text onto the base logo image.
     *
     * Returns false when the GD extension or required assets are absent.
     */
    public function createLogo(): bool
    {
        if (!extension_loaded('gd')) {
            return false;
        }

        $logoPath = $this->targetDir . '/assets/images/logoModule.png';
        $fontPath = $this->targetDir . '/assets/images/VeraBd.ttf';
        if (!file_exists($logoPath) || !file_exists($fontPath)) {
            return false;
        }

        $image = imagecreatefrompng($logoPath);
        if ($image === false) {
            return false;
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        // Erase the old module name text area
        $grey = imagecolorallocate($image, 237, 237, 237);
        if ($grey === false) {
            return false;
        }
        imagefilledrectangle($image, 5, 35, 85, 46, $grey);

        // Write the new dirname centred in the same area
        $black = imagecolorallocate($image, 0, 0, 0);
        if ($black === false) {
            return false;
        }
        $label  = ucfirst(mb_strtolower($this->targetName));
        $offset = (int) ((80 - mb_strlen($label) * 6.5) / 2);
        imagefttext($image, 8.5, 0, $offset, 45, $black, $fontPath, $label, []);

        imagepng($image, $logoPath);

        return true;
    }

    /**
     * Get the search patterns (useful for testing).
     *
     * @return list<string>
     */
    public function getSearchPatterns(): array
    {
        return $this->searchPatterns;
    }

    /**
     * Get the replacement patterns (useful for testing).
     *
     * @return list<string>
     */
    public function getReplacePatterns(): array
    {
        return $this->replacePatterns;
    }

    /**
     * Recursively copy a path, applying text replacements.
     */
    private function cloneRecursive(string $path): void
    {
        $newPath = str_replace($this->searchPatterns[0], $this->replacePatterns[0], $path);

        if (is_dir($path)) {
            if (!mkdir($newPath) && !is_dir($newPath)) {
                throw new \RuntimeException(sprintf('Directory "%s" could not be created', $newPath));
            }
            $handle = opendir($path);
            if ($handle) {
                while (false !== ($file = readdir($handle))) {
                    if (str_starts_with($file, '.')) {
                        continue;
                    }
                    $this->cloneRecursive($path . '/' . $file);
                }
                closedir($handle);
            }
        } else {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, self::BINARY_EXTENSIONS, true)) {
                copy($path, $newPath);
            } else {
                $content = file_get_contents($path);
                if ($content !== false) {
                    $content = str_replace($this->searchPatterns, $this->replacePatterns, $content);
                    file_put_contents($newPath, $content);
                }
            }
        }
    }
}
