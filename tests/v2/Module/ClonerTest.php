<?php

declare(strict_types=1);

namespace Xmf\Test\Module;

use PHPUnit\Framework\TestCase;
use Xmf\Module\Cloner;

final class ClonerTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/xmf_cloner_test_' . uniqid();
        mkdir($this->tempDir . '/modules', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempDir);
    }

    public function testReplacementPatterns(): void
    {
        $cloner = new Cloner('/tmp/modules/xmfblog', 'xmfblog', 'newblog');

        $this->assertSame(['xmfblog', 'XMFBLOG', 'Xmfblog'], $cloner->getSearchPatterns());
        $this->assertSame(['newblog', 'NEWBLOG', 'Newblog'], $cloner->getReplacePatterns());
    }

    public function testThreeVariantsGenerated(): void
    {
        $cloner = new Cloner('/tmp/modules/mymod', 'mymod', 'coolmod');

        $this->assertSame(['mymod', 'MYMOD', 'Mymod'], $cloner->getSearchPatterns());
        $this->assertSame(['coolmod', 'COOLMOD', 'Coolmod'], $cloner->getReplacePatterns());
    }

    public function testCloneCreatesTargetDirectory(): void
    {
        $sourceDir = $this->tempDir . '/modules/xmfblog';
        mkdir($sourceDir);
        file_put_contents($sourceDir . '/test.php', '<?php // xmfblog XMFBLOG Xmfblog');

        $cloner = new Cloner($sourceDir, 'xmfblog', 'myblog');
        $cloner->clone();

        $targetDir = $this->tempDir . '/modules/myblog';
        $this->assertDirectoryExists($targetDir);
        $this->assertFileExists($targetDir . '/test.php');
    }

    public function testTextFilesHaveReplacements(): void
    {
        $sourceDir = $this->tempDir . '/modules/xmfblog';
        mkdir($sourceDir);
        file_put_contents(
            $sourceDir . '/config.php',
            "<?php\n\$mod = 'xmfblog';\ndefine('_MI_XMFBLOG_NAME', 'Xmfblog Blog');\n",
        );

        $cloner = new Cloner($sourceDir, 'xmfblog', 'myblog');
        $cloner->clone();

        $content = file_get_contents($this->tempDir . '/modules/myblog/config.php');
        $this->assertStringContainsString("'myblog'", $content);
        $this->assertStringContainsString('_MI_MYBLOG_NAME', $content);
        $this->assertStringContainsString('Myblog Blog', $content);
        $this->assertStringNotContainsString('xmfblog', $content);
        $this->assertStringNotContainsString('XMFBLOG', $content);
        $this->assertStringNotContainsString('Xmfblog', $content);
    }

    public function testBinaryFilesCopiedWithoutReplacement(): void
    {
        $sourceDir = $this->tempDir . '/modules/xmfblog';
        mkdir($sourceDir);
        // Create a fake PNG with the source name in it
        $binaryContent = "\x89PNG\r\n\x1a\nxmfblog";
        file_put_contents($sourceDir . '/logo.png', $binaryContent);

        $cloner = new Cloner($sourceDir, 'xmfblog', 'myblog');
        $cloner->clone();

        $copiedContent = file_get_contents($this->tempDir . '/modules/myblog/logo.png');
        // Binary file should NOT have replacements
        $this->assertStringContainsString('xmfblog', $copiedContent);
    }

    public function testRecursiveDirectoryCopy(): void
    {
        $sourceDir = $this->tempDir . '/modules/xmfblog';
        mkdir($sourceDir . '/admin', 0777, true);
        mkdir($sourceDir . '/src', 0777, true);
        file_put_contents($sourceDir . '/admin/index.php', '<?php // xmfblog admin');
        file_put_contents($sourceDir . '/src/Post.php', '<?php namespace Xmfblog;');

        $cloner = new Cloner($sourceDir, 'xmfblog', 'myblog');
        $cloner->clone();

        $targetDir = $this->tempDir . '/modules/myblog';
        $this->assertDirectoryExists($targetDir . '/admin');
        $this->assertDirectoryExists($targetDir . '/src');
        $this->assertFileExists($targetDir . '/admin/index.php');
        $this->assertFileExists($targetDir . '/src/Post.php');

        $adminContent = file_get_contents($targetDir . '/admin/index.php');
        $this->assertStringContainsString('myblog', $adminContent);

        $srcContent = file_get_contents($targetDir . '/src/Post.php');
        $this->assertStringContainsString('Myblog', $srcContent);
    }

    public function testCreateLogoReturnsFalseWhenAssetsAbsent(): void
    {
        $sourceDir = $this->tempDir . '/modules/xmfblog';
        mkdir($sourceDir);
        file_put_contents($sourceDir . '/test.txt', 'xmfblog');

        $cloner = new Cloner($sourceDir, 'xmfblog', 'myblog');
        $cloner->clone();

        // No logo or font exists in target, should return false gracefully
        $this->assertFalse($cloner->createLogo());
    }

    public function testDotFilesSkipped(): void
    {
        $sourceDir = $this->tempDir . '/modules/xmfblog';
        mkdir($sourceDir);
        file_put_contents($sourceDir . '/test.php', '<?php // xmfblog');
        file_put_contents($sourceDir . '/.gitignore', 'vendor/');

        $cloner = new Cloner($sourceDir, 'xmfblog', 'myblog');
        $cloner->clone();

        $targetDir = $this->tempDir . '/modules/myblog';
        $this->assertFileExists($targetDir . '/test.php');
        $this->assertFileDoesNotExist($targetDir . '/.gitignore');
    }

    /**
     * Recursively remove a directory.
     */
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
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
