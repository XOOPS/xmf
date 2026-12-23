<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Loader\ManifestReader;

#[CoversClass(ManifestReader::class)]
final class ManifestReaderTest extends TestCase
{
    private string $coreRoot;
    private string $modulesRoot;

    protected function setUp(): void
    {
        $base              = sys_get_temp_dir() . '/xmf_i18n_manifest_' . uniqid();
        $this->coreRoot    = $base . '/core';
        $this->modulesRoot = $base . '/modules';

        mkdir($this->coreRoot . '/locale/pt_BR', 0777, true);
        file_put_contents(
            $this->coreRoot . '/locale/pt_BR/manifest.json',
            json_encode(['fallback_locale' => 'pt', 'name' => 'Portuguese (Brazil)'])
        );

        mkdir($this->coreRoot . '/locale/en_US', 0777, true);
        file_put_contents(
            $this->coreRoot . '/locale/en_US/manifest.json',
            json_encode(['fallback_locale' => 'en_US']) // self-referential
        );

        mkdir($this->coreRoot . '/locale/de_DE', 0777, true);
        file_put_contents($this->coreRoot . '/locale/de_DE/manifest.json', 'not json{{{');
    }

    protected function tearDown(): void
    {
        $this->rrmdir(dirname($this->coreRoot));
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    #[Test]
    public function manifestReadsDecodedJson(): void
    {
        $reader = new ManifestReader($this->coreRoot, $this->modulesRoot);

        self::assertSame(
            ['fallback_locale' => 'pt', 'name' => 'Portuguese (Brazil)'],
            $reader->manifest('', 'pt_BR')
        );
    }

    #[Test]
    public function manifestReturnsEmptyArrayWhenMissing(): void
    {
        $reader = new ManifestReader($this->coreRoot, $this->modulesRoot);

        self::assertSame([], $reader->manifest('', 'fr_FR'));
    }

    #[Test]
    public function manifestReturnsEmptyArrayOnBadJson(): void
    {
        $reader = new ManifestReader($this->coreRoot, $this->modulesRoot);

        self::assertSame([], $reader->manifest('', 'de_DE'));
    }

    #[Test]
    public function fallbackLocaleNormalizesDeclaredValue(): void
    {
        $reader = new ManifestReader($this->coreRoot, $this->modulesRoot);

        self::assertSame('pt', $reader->fallbackLocale('', 'pt_BR'));
    }

    #[Test]
    public function fallbackLocaleNullWhenAbsent(): void
    {
        $reader = new ManifestReader($this->coreRoot, $this->modulesRoot);

        self::assertNull($reader->fallbackLocale('', 'fr_FR'));
    }

    #[Test]
    public function fallbackLocaleNullWhenSelfReferential(): void
    {
        $reader = new ManifestReader($this->coreRoot, $this->modulesRoot);

        self::assertNull($reader->fallbackLocale('', 'en_US'));
    }

    #[Test]
    public function invalidComponentsReturnEmptyNeverThrow(): void
    {
        $reader = new ManifestReader($this->coreRoot, $this->modulesRoot);

        self::assertSame([], $reader->manifest('../evil', 'pt_BR'));
        self::assertSame([], $reader->manifest('', '../../etc'));
        self::assertNull($reader->fallbackLocale('../evil', 'pt_BR'));
    }
}
