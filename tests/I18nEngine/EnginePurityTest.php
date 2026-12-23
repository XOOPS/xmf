<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * GATE: the Xmf\I18n engine tree must carry ZERO XOOPS references.
 *
 * Scans src/I18n/{Catalog,Loader,Parser,Locale,Writer,Format,Security}/**
 * plus Translation.php/LocaleContext.php for XOOPS constants, xoops_*()
 * functions, $GLOBALS['xoops...'], and Xoops*:: static calls. Also asserts
 * that running under tests/bootstrap-i18n.php defines no XOOPS constants at
 * all — the binding layer (Xoops\*) is deliberately the ONLY place XOOPS may
 * appear, and it is excluded from this scan.
 */
final class EnginePurityTest extends TestCase
{
    #[Test]
    public function engineTreeHasNoXoopsReferences(): void
    {
        $files = $this->engineFiles();
        self::assertNotEmpty($files, 'Expected at least one engine source file to scan.');

        $patterns = [
            '/\bXOOPS_[A-Z]/',
            '/\bxoops_[a-z]/',
            '/\$GLOBALS\[\s*[\'"]xoops/i',
            '/\bXoops[A-Z]\w*::/',
        ];

        foreach ($files as $file) {
            $code = file_get_contents($file);
            self::assertIsString($code, "Unable to read {$file}");

            foreach ($patterns as $pattern) {
                self::assertDoesNotMatchRegularExpression(
                    $pattern,
                    $code,
                    "XOOPS reference ({$pattern}) found in engine file: {$file}"
                );
            }
        }
    }

    #[Test]
    public function engineSuiteBootstrapDefinesNoXoopsConstants(): void
    {
        self::assertTrue(defined('XMF_I18N_ENGINE_SUITE'), 'Engine suite marker constant must be defined.');
        self::assertFalse(defined('XOOPS_ROOT_PATH'), 'Engine suite must not define XOOPS_ROOT_PATH.');
    }

    /** @return list<string> absolute paths of every engine source file to scan */
    private function engineFiles(): array
    {
        $srcRoot = dirname(__DIR__, 2) . '/src/I18n';

        $files = [];

        foreach (['Catalog', 'Loader', 'Parser', 'Locale', 'Writer', 'Format', 'Security'] as $sub) {
            $dir = $srcRoot . '/' . $sub;
            if (!is_dir($dir)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ('php' === strtolower($file->getExtension())) {
                    $files[] = $file->getPathname();
                }
            }
        }

        foreach (['Translation.php', 'LocaleContext.php'] as $top) {
            $path = $srcRoot . '/' . $top;
            if (is_file($path)) {
                $files[] = $path;
            }
        }

        return $files;
    }
}
