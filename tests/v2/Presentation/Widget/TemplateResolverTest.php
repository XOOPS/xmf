<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\TemplateResolver;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetVariantDef;

#[CoversClass(TemplateResolver::class)]
final class TemplateResolverTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Filesystem test state
    // -----------------------------------------------------------------------

    private string $tmpBase = '';

    protected function setUp(): void
    {
        parent::setUp();

        // Create a unique temp base for each test run
        $this->tmpBase = sys_get_temp_dir() . '/xmf_resolver_test_' . uniqid('', true);
        mkdir($this->tmpBase . '/theme', 0777, true);
        mkdir($this->tmpBase . '/module', 0777, true);
        mkdir($this->tmpBase . '/framework', 0777, true);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // Recursively remove temp directories
        $this->removeDir($this->tmpBase);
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
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        ?string $template,
        array $variants = [],
    ): WidgetDefinition {
        return new WidgetDefinition(
            name: 'test-widget',
            title: 'Test Widget',
            category: 'content',
            cacheTtl: null,
            template: $template,
            description: '',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: new PropSchema(),
            variants: $variants,
        );
    }

    private function touchFile(string $dir, string $name): string
    {
        $path = rtrim($dir, '/\\') . '/' . $name;
        file_put_contents($path, '');
        return $path;
    }

    // -----------------------------------------------------------------------
    // Existing tests (no-cascade behavior — backward compat)
    // -----------------------------------------------------------------------

    #[Test]
    public function resolveWithNoVariantReturnsBaseTemplate(): void
    {
        $def      = $this->makeDefinition('widgets/base.tpl');
        $resolver = new TemplateResolver();

        self::assertSame('widgets/base.tpl', $resolver->resolve($def));
    }

    #[Test]
    public function resolveWithValidVariantNameReturnsVariantTemplate(): void
    {
        $variant  = new WidgetVariantDef(name: 'grid', template: 'widgets/grid.tpl');
        $def      = $this->makeDefinition('widgets/base.tpl', [$variant]);
        $resolver = new TemplateResolver();

        self::assertSame('widgets/grid.tpl', $resolver->resolve($def, 'grid'));
    }

    #[Test]
    public function resolveWithUnknownVariantFallsBackToBaseTemplate(): void
    {
        $variant  = new WidgetVariantDef(name: 'list', template: 'widgets/list.tpl');
        $def      = $this->makeDefinition('widgets/base.tpl', [$variant]);
        $resolver = new TemplateResolver();

        self::assertSame('widgets/base.tpl', $resolver->resolve($def, 'nonexistent'));
    }

    #[Test]
    public function resolveReturnsNullWhenNoTemplateAndNoVariantMatches(): void
    {
        $def      = $this->makeDefinition(null);
        $resolver = new TemplateResolver();

        self::assertNull($resolver->resolve($def, 'nonexistent'));
    }

    #[Test]
    public function resolveWithNullVariantReturnsBaseTemplate(): void
    {
        $variant  = new WidgetVariantDef(name: 'grid', template: 'widgets/grid.tpl');
        $def      = $this->makeDefinition('widgets/base.tpl', [$variant]);
        $resolver = new TemplateResolver();

        self::assertSame('widgets/base.tpl', $resolver->resolve($def, null));
    }

    // -----------------------------------------------------------------------
    // New cascade tests
    // -----------------------------------------------------------------------

    #[Test]
    public function cascadeThemePathTakesPrecedenceOverModuleAndFramework(): void
    {
        $tpl = 'widget.tpl';
        $themeFile     = $this->touchFile($this->tmpBase . '/theme', $tpl);
        $this->touchFile($this->tmpBase . '/module', $tpl);
        $this->touchFile($this->tmpBase . '/framework', $tpl);

        $def      = $this->makeDefinition($tpl);
        $resolver = new TemplateResolver(
            themePath:     $this->tmpBase . '/theme',
            modulePath:    $this->tmpBase . '/module',
            frameworkPath: $this->tmpBase . '/framework',
        );

        self::assertSame($themeFile, $resolver->resolve($def));
    }

    #[Test]
    public function cascadeFallsThroughToModuleWhenThemeFileMissing(): void
    {
        $tpl = 'widget.tpl';
        // No theme file
        $moduleFile = $this->touchFile($this->tmpBase . '/module', $tpl);
        $this->touchFile($this->tmpBase . '/framework', $tpl);

        $def      = $this->makeDefinition($tpl);
        $resolver = new TemplateResolver(
            themePath:     $this->tmpBase . '/theme',
            modulePath:    $this->tmpBase . '/module',
            frameworkPath: $this->tmpBase . '/framework',
        );

        self::assertSame($moduleFile, $resolver->resolve($def));
    }

    #[Test]
    public function cascadeFallsThroughToFrameworkWhenThemeAndModuleFilesAreMissing(): void
    {
        $tpl = 'widget.tpl';
        // No theme or module file
        $frameworkFile = $this->touchFile($this->tmpBase . '/framework', $tpl);

        $def      = $this->makeDefinition($tpl);
        $resolver = new TemplateResolver(
            themePath:     $this->tmpBase . '/theme',
            modulePath:    $this->tmpBase . '/module',
            frameworkPath: $this->tmpBase . '/framework',
        );

        self::assertSame($frameworkFile, $resolver->resolve($def));
    }

    #[Test]
    public function cascadeReturnsTemplateNameAsIsWhenNoCascadeFileExists(): void
    {
        $tpl = 'widget.tpl';
        // No files created in any path

        $def      = $this->makeDefinition($tpl);
        $resolver = new TemplateResolver(
            themePath:     $this->tmpBase . '/theme',
            modulePath:    $this->tmpBase . '/module',
            frameworkPath: $this->tmpBase . '/framework',
        );

        // Falls back to the raw template name from the definition
        self::assertSame($tpl, $resolver->resolve($def));
    }

    #[Test]
    public function noCascadePathsConfiguredReturnsTemplateNameFromDefinition(): void
    {
        $def      = $this->makeDefinition('db:widgets/base.tpl');
        $resolver = new TemplateResolver(); // no paths — backward compat

        self::assertSame('db:widgets/base.tpl', $resolver->resolve($def));
    }

    #[Test]
    public function cascadeWithVariantUsesVariantTemplateInCascade(): void
    {
        $tpl = 'widget-grid.tpl';
        // Only place the variant template in the module path
        $moduleFile = $this->touchFile($this->tmpBase . '/module', $tpl);

        $variant  = new WidgetVariantDef(name: 'grid', template: $tpl);
        $def      = $this->makeDefinition('widget-base.tpl', [$variant]);
        $resolver = new TemplateResolver(
            themePath:     $this->tmpBase . '/theme',
            modulePath:    $this->tmpBase . '/module',
            frameworkPath: $this->tmpBase . '/framework',
        );

        self::assertSame($moduleFile, $resolver->resolve($def, 'grid'));
    }
}
