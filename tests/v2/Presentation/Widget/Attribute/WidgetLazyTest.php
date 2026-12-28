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

namespace Xmf\Test\Presentation\Widget\Attribute;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\WidgetLazy;

#[CoversClass(WidgetLazy::class)]
final class WidgetLazyTest extends TestCase
{
    #[Test]
    public function constructionStoresPlaceholderAndNoscriptFallback(): void
    {
        $attr = new WidgetLazy(
            placeholder: '<div class="spinner"></div>',
            noscriptFallback: false,
        );

        self::assertSame('<div class="spinner"></div>', $attr->placeholder);
        self::assertFalse($attr->noscriptFallback);
    }

    #[Test]
    public function defaultValues(): void
    {
        $attr = new WidgetLazy();

        self::assertSame('<div class="widget-loading"></div>', $attr->placeholder);
        self::assertTrue($attr->noscriptFallback);
    }

    #[Test]
    public function isReadonlyClass(): void
    {
        $ref = new \ReflectionClass(WidgetLazy::class);
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function reflectionConfirmsTargetClass(): void
    {
        $ref = new \ReflectionClass(WidgetLazy::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_CLASS, $attr->flags);
    }
}
