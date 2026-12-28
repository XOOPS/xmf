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

namespace Xmf\Test\Presentation\Widget\Stock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\ContactWidget;
use Xmf\Presentation\Widget\WidgetDefinition;

#[CoversClass(ContactWidget::class)]
final class ContactWidgetTest extends TestCase
{
    /** @param array<string, mixed> $props */
    private function makeWidget(array $props = []): ContactWidget
    {
        $schema = PropSchema::fromClass(ContactWidget::class);
        $def = new WidgetDefinition(name: 'xmf:contact', title: 'Contact Form', category: 'forms', cacheTtl: null, template: null, description: '', class: ContactWidget::class, manifestPath: null, dataProviderClass: null, schema: $schema);
        return new ContactWidget($def, $props);
    }

    #[Test] public function hasWidgetAttribute(): void { $a = (new \ReflectionClass(ContactWidget::class))->getAttributes(Widget::class)[0]->newInstance(); self::assertSame('xmf:contact', $a->name); self::assertSame('forms', $a->category); }
    #[Test] public function hasNineVariants(): void { self::assertCount(9, (new \ReflectionClass(ContactWidget::class))->getAttributes(WidgetVariant::class)); }
    #[Test] public function getDataDefaults(): void { $d = $this->makeWidget()->getData(); self::assertSame('', $d['title']); self::assertSame('Send', $d['submitText']); self::assertSame('', $d['actionUrl']); }
    #[Test] public function renderHtmlBem(): void { $w = $this->makeWidget(['title' => 'Contact Us', 'submitText' => 'Submit', 'actionUrl' => '/send']); $h = $w->renderHtml($w->getData()); self::assertStringContainsString('xmf-contact', $h); self::assertStringContainsString('xmf-contact__form', $h); self::assertStringContainsString('xmf-contact__submit', $h); }
    #[Test] public function isNotFinal(): void { self::assertFalse((new \ReflectionClass(ContactWidget::class))->isFinal()); }
}
