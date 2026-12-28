<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\ManifestWidget;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\VisibilityChecker;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetInterface;

#[CoversClass(VisibilityChecker::class)]
final class VisibilityCheckerTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(array $visibilityGroups = []): WidgetDefinition
    {
        return new WidgetDefinition(
            name: 'test-widget',
            title: 'Test Widget',
            category: 'content',
            cacheTtl: null,
            template: null,
            description: '',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: new PropSchema(),
            visibilityGroups: $visibilityGroups,
        );
    }

    private function makeWidget(bool $visible = true): WidgetInterface
    {
        return new class($visible) implements WidgetInterface {
            public function __construct(private readonly bool $visible) {}
            public function name(): string { return 'stub'; }
            public function title(): string { return 'Stub'; }
            public function category(): string { return 'misc'; }
            public function propSchema(): PropSchema { return new PropSchema(); }
            /** @return array<string, mixed> */
            public function props(): array { return []; }
            /** @return array<string, mixed> */
            public function getData(): array { return []; }
            public function isVisible(): bool { return $this->visible; }
            /**
             * @param array<string, mixed>|null $precomputedData
             * @return array<string, mixed>
             */
            public function toViewModel(?array $precomputedData = null): array { return []; }
        };
    }

    // -----------------------------------------------------------------------
    // Tests
    // -----------------------------------------------------------------------

    #[Test]
    public function visibleWhenNoVisibilityGroupsDefined(): void
    {
        $checker    = new VisibilityChecker();
        $widget     = $this->makeWidget(true);
        $definition = $this->makeDefinition([]);

        self::assertTrue($checker->isVisible($widget, $definition));
    }

    #[Test]
    public function visibleWhenWidgetIsVisibleReturnsTrueAndNoGroups(): void
    {
        $checker    = new VisibilityChecker(fn() => [1, 2, 3]);
        $widget     = $this->makeWidget(true);
        $definition = $this->makeDefinition([]);

        self::assertTrue($checker->isVisible($widget, $definition));
    }

    #[Test]
    public function notVisibleWhenWidgetIsVisibleReturnsFalse(): void
    {
        $checker    = new VisibilityChecker();
        $widget     = $this->makeWidget(false);
        $definition = $this->makeDefinition([]);

        self::assertFalse($checker->isVisible($widget, $definition));
    }

    #[Test]
    public function visibleWhenUserGroupsOverlapWithWidgetVisibilityGroups(): void
    {
        $checker    = new VisibilityChecker(fn() => [1, 3, 5]);
        $widget     = $this->makeWidget(true);
        $definition = $this->makeDefinition([3, 7]);

        self::assertTrue($checker->isVisible($widget, $definition));
    }

    #[Test]
    public function notVisibleWhenNoGroupOverlap(): void
    {
        $checker    = new VisibilityChecker(fn() => [2, 4]);
        $widget     = $this->makeWidget(true);
        $definition = $this->makeDefinition([1, 3]);

        self::assertFalse($checker->isVisible($widget, $definition));
    }

    #[Test]
    public function visibleWhenNoGroupResolverProvided(): void
    {
        $checker    = new VisibilityChecker(null);
        $widget     = $this->makeWidget(true);
        // Groups defined, but no resolver — default permissive
        $definition = $this->makeDefinition([1, 2]);

        self::assertTrue($checker->isVisible($widget, $definition));
    }

    #[Test]
    public function visibleWhenVisibilityGroupsDefinedAndResolverReturnsMatchingGroup(): void
    {
        $checker    = new VisibilityChecker(fn() => [10, 20]);
        $widget     = $this->makeWidget(true);
        $definition = $this->makeDefinition([20, 30]);

        self::assertTrue($checker->isVisible($widget, $definition));
    }
}
