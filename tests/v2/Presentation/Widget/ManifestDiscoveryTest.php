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

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Manifest\ManifestDiscovery;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(ManifestDiscovery::class)]
final class ManifestDiscoveryTest extends TestCase
{
    private string $fixturesDir;
    private ManifestDiscovery $discovery;

    protected function setUp(): void
    {
        $this->fixturesDir = \dirname(__DIR__, 3) . '/fixtures/widgets';
        $this->discovery   = new ManifestDiscovery();
    }

    // -----------------------------------------------------------------------
    // discover() — happy path
    // -----------------------------------------------------------------------

    #[Test]
    public function discoverReturnsArrayKeyedByWidgetName(): void
    {
        $heroDir = $this->fixturesDir . '/hero';

        $result = $this->discovery->discover($heroDir);

        self::assertArrayHasKey('test:hero', $result);
    }

    #[Test]
    public function discoverReturnsWidgetDefinitionInstance(): void
    {
        $heroDir = $this->fixturesDir . '/hero';

        $result = $this->discovery->discover($heroDir);

        self::assertInstanceOf(WidgetDefinition::class, $result['test:hero']);
    }

    #[Test]
    public function parsedDefinitionHasCorrectScalarFields(): void
    {
        $heroDir = $this->fixturesDir . '/hero';
        $result  = $this->discovery->discover($heroDir);
        $def     = $result['test:hero'];

        self::assertSame('test:hero', $def->name);
        self::assertSame('Hero Banner', $def->title);
        self::assertSame('layout', $def->category);
        self::assertSame(300, $def->cacheTtl);
        self::assertSame('hero.tpl', $def->template);
        self::assertSame('A test hero widget', $def->description);
    }

    #[Test]
    public function propsAreParsedIntoPropSchema(): void
    {
        $heroDir = $this->fixturesDir . '/hero';
        $result  = $this->discovery->discover($heroDir);
        $schema  = $result['test:hero']->propSchema();

        self::assertTrue($schema->has('title'));
        self::assertTrue($schema->has('subtitle'));
    }

    #[Test]
    public function variantsAreParsedCorrectly(): void
    {
        $heroDir  = $this->fixturesDir . '/hero';
        $result   = $this->discovery->discover($heroDir);
        $def      = $result['test:hero'];
        $variants = $def->variants;

        self::assertCount(2, $variants);

        // Find by name to avoid order dependency
        $names = array_map(static fn($v) => $v->name, $variants);
        self::assertContains('centered', $names);
        self::assertContains('split', $names);

        $centered = $def->variant('centered');
        self::assertNotNull($centered);
        self::assertSame('hero-centered.tpl', $centered->template);

        $split = $def->variant('split');
        self::assertNotNull($split);
        self::assertSame('hero-split.tpl', $split->template);
        self::assertSame(['alignment' => 'left'], $split->defaultProps);
    }

    #[Test]
    public function assetsAreParsedCorrectly(): void
    {
        $heroDir = $this->fixturesDir . '/hero';
        $result  = $this->discovery->discover($heroDir);
        $assets  = $result['test:hero']->assets;

        // 1 CSS entry + 1 JS entry
        self::assertCount(2, $assets);

        $cssAsset = array_values(array_filter($assets, static fn($a) => $a->css !== ''))[0] ?? null;
        self::assertNotNull($cssAsset);
        self::assertSame('hero.css', $cssAsset->css);

        $jsAsset = array_values(array_filter($assets, static fn($a) => $a->js !== ''))[0] ?? null;
        self::assertNotNull($jsAsset);
        self::assertSame('hero.js', $jsAsset->js);
    }

    #[Test]
    public function cacheTagsAreParsedCorrectly(): void
    {
        $heroDir = $this->fixturesDir . '/hero';
        $result  = $this->discovery->discover($heroDir);

        self::assertSame(['test:content'], $result['test:hero']->cacheTags);
    }

    // -----------------------------------------------------------------------
    // discover() — error cases
    // -----------------------------------------------------------------------

    #[Test]
    public function discoverSkipsBrokenJsonGracefully(): void
    {
        // Only the broken fixture directory — must not throw
        $brokenDir = $this->fixturesDir . '/broken';

        $result = $this->discovery->discover($brokenDir);

        self::assertSame([], $result);
    }

    #[Test]
    public function discoverSkipsManifestsWithoutNameField(): void
    {
        $noNameDir = $this->fixturesDir . '/no-name';

        $result = $this->discovery->discover($noNameDir);

        self::assertSame([], $result);
    }

    #[Test]
    public function discoverReturnsEmptyArrayForNonExistentDirectory(): void
    {
        $result = $this->discovery->discover('/nonexistent/path/that/does/not/exist');

        self::assertSame([], $result);
    }

    // -----------------------------------------------------------------------
    // isManifestBased / isClassBased flags
    // -----------------------------------------------------------------------

    #[Test]
    public function manifestBasedFlagIsTrueAndClassBasedIsFalse(): void
    {
        $heroDir = $this->fixturesDir . '/hero';
        $result  = $this->discovery->discover($heroDir);
        $def     = $result['test:hero'];

        self::assertTrue($def->isManifestBased());
        self::assertFalse($def->isClassBased());
    }

    #[Test]
    public function manifestPathPointsToActualFile(): void
    {
        $heroDir = $this->fixturesDir . '/hero';
        $result  = $this->discovery->discover($heroDir);
        $def     = $result['test:hero'];

        self::assertNotNull($def->manifestPath);
        self::assertFileExists($def->manifestPath);
        self::assertStringEndsWith('widget.json', $def->manifestPath);
    }

    // -----------------------------------------------------------------------
    // XBB compatibility: 'attributes' normalized to 'props'
    // -----------------------------------------------------------------------

    #[Test]
    public function xbbAttributesKeyIsNormalizedToProps(): void
    {
        $xbbDir = $this->fixturesDir . '/xbb-compat';
        $result = $this->discovery->discover($xbbDir);

        self::assertArrayHasKey('test:xbb-button', $result);

        $schema = $result['test:xbb-button']->propSchema();
        self::assertTrue($schema->has('label'));
        self::assertTrue($schema->has('url'));
    }

    // -----------------------------------------------------------------------
    // Full scan across all fixture subdirectories
    // -----------------------------------------------------------------------

    #[Test]
    public function discoverScansSubdirectoriesRecursively(): void
    {
        // The full fixtures/widgets dir contains hero + xbb-compat (valid)
        // plus broken + no-name (skipped). Expect exactly 2 definitions.
        $result = $this->discovery->discover($this->fixturesDir);

        self::assertArrayHasKey('test:hero', $result);
        self::assertArrayHasKey('test:xbb-button', $result);
        // Broken and no-name must be silently skipped
        self::assertCount(2, $result);
    }
}
