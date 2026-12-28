<?php

declare(strict_types=1);

namespace Xmf\Test\Template;

use PHPUnit\Framework\TestCase;
use Xmf\Template\TemplateManifest;

final class TemplateManifestTest extends TestCase
{
    public function testBuildDbOverridesFileForSameName(): void
    {
        $manifest = TemplateManifest::build(
            ['common/header' => '/path/to/header.tpl'],
            ['common/header' => '42'],
        );

        self::assertTrue($manifest->isCustomized('common/header'));
        self::assertSame('db', $manifest->sourceOf('common/header'));
        self::assertSame('42', $manifest->pathFor('common/header'));
    }

    public function testFileOnlyNameIsNotCustomized(): void
    {
        $manifest = TemplateManifest::build(
            ['common/footer' => '/path/to/footer.tpl'],
            [],
        );

        self::assertFalse($manifest->isCustomized('common/footer'));
        self::assertSame('file', $manifest->sourceOf('common/footer'));
        self::assertSame('/path/to/footer.tpl', $manifest->pathFor('common/footer'));
    }

    public function testUnknownNameReturnsNulls(): void
    {
        $manifest = TemplateManifest::build([], []);

        self::assertFalse($manifest->isCustomized('nowhere'));
        self::assertNull($manifest->sourceOf('nowhere'));
        self::assertNull($manifest->pathFor('nowhere'));
    }

    public function testNamesReturnsAllKeys(): void
    {
        $manifest = TemplateManifest::build(
            ['a' => '/a.tpl', 'b' => '/b.tpl'],
            ['c' => '7'],
        );

        self::assertSame(['a', 'b', 'c'], $manifest->names());
    }

    public function testToPhpSourceRoundTripsThroughFromArray(): void
    {
        $manifest = TemplateManifest::build(
            ['common/header' => '/path/to/header.tpl'],
            ['common/header' => '42'],
        );

        $source = $manifest->toPhpSource();
        self::assertStringStartsWith('<?php return', $source);

        $tmpFile = tempnam(sys_get_temp_dir(), 'xmf_manifest_') . '.php';
        file_put_contents($tmpFile, $source);

        try {
            $entries = require $tmpFile;
            $rebuilt = TemplateManifest::fromArray($entries);

            self::assertTrue($rebuilt->isCustomized('common/header'));
            self::assertSame('db', $rebuilt->sourceOf('common/header'));
            self::assertSame('42', $rebuilt->pathFor('common/header'));
            self::assertSame($manifest->names(), $rebuilt->names());
        } finally {
            unlink($tmpFile);
        }
    }
}
