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

namespace Xmf\Test\Presentation\Widget\Event;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Event\EventInterface;
use Xmf\Presentation\Widget\Event\WidgetRegistered;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(WidgetRegistered::class)]
final class WidgetRegisteredTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeDefinition(
        string $name = 'test-widget',
        string $title = 'Test Widget',
        string $category = 'content',
    ): WidgetDefinition {
        return new WidgetDefinition(
            name: $name,
            title: $title,
            category: $category,
            cacheTtl: null,
            template: null,
            description: '',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: new PropSchema(),
        );
    }

    // -----------------------------------------------------------------------
    // Constructor / property storage
    // -----------------------------------------------------------------------

    #[Test]
    public function constructorStoresDefinition(): void
    {
        $definition = $this->makeDefinition(name: 'my-widget');
        $event      = new WidgetRegistered($definition);

        self::assertSame($definition, $event->definition);
    }

    #[Test]
    public function definitionNameIsAccessibleViaEvent(): void
    {
        $definition = $this->makeDefinition(name: 'hero-banner');
        $event      = new WidgetRegistered($definition);

        self::assertSame('hero-banner', $event->definition->name);
    }

    #[Test]
    public function definitionTitleIsAccessibleViaEvent(): void
    {
        $definition = $this->makeDefinition(title: 'Hero Banner');
        $event      = new WidgetRegistered($definition);

        self::assertSame('Hero Banner', $event->definition->title);
    }

    #[Test]
    public function definitionCategoryIsAccessibleViaEvent(): void
    {
        $definition = $this->makeDefinition(category: 'sidebar');
        $event      = new WidgetRegistered($definition);

        self::assertSame('sidebar', $event->definition->category);
    }

    // -----------------------------------------------------------------------
    // EventInterface contract
    // -----------------------------------------------------------------------

    #[Test]
    public function implementsEventInterface(): void
    {
        $definition = $this->makeDefinition();
        $event      = new WidgetRegistered($definition);

        self::assertInstanceOf(EventInterface::class, $event);
    }
}
