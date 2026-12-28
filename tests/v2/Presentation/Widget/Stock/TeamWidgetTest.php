<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\TeamWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(TeamWidget::class)]
final class TeamWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): TeamWidget
    {
        $schema = PropSchema::fromClass(TeamWidget::class);
        $def = new WidgetDefinition(name: 'xmf:team', title: 'Team', category: 'social', cacheTtl: null, template: null, description: '', class: TeamWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new TeamWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(TeamWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:team', $a->name); }
    #[Test] public function hasFourVariants(): void { self::assertCount(4, (new \ReflectionClass(TeamWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame([], $d['members']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['members' => [['name' => 'Alice', 'role' => 'Dev']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-team__member', $h); self::assertStringContainsString('Alice', $h); }
    #[Test] public function renderHtmlImage(): void { $w = $this->makeWidget(['members' => [['name' => 'Bob', 'image' => '/bob.jpg']]]); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('<img', $h); self::assertStringContainsString('/bob.jpg', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(TeamWidget::class))->isFinal()); }
}
