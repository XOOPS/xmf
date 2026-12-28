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

namespace Xmf\Presentation\Widget\Stock;

use Xmf\Presentation\Widget\AbstractWidget;
use Xmf\Presentation\Widget\Attribute\Prop;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\RenderableWidgetInterface;

/** @tier extended */
#[Widget(name: 'xmf:divider', title: 'Divider', category: 'layout', description: 'Section dividers and spacers')]
#[WidgetVariant(name: 'hr', template: 'widget/divider/hr.tpl')]
#[WidgetVariant(name: 'section', template: 'widget/divider/section.tpl')]
#[WidgetVariant(name: 'dsection', template: 'widget/divider/dsection.tpl')]
class DividerWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Divider Text')]
    protected string $text = '';

    #[Prop(type: 'string', default: '', label: 'Icon CSS class')]
    protected string $icon = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return ['text' => $this->text, 'icon' => $this->icon];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $text = htmlspecialchars(self::str($data['text'] ?? ''), ENT_QUOTES);
        if ($text !== '') {
            return '<div class="xmf-divider xmf-divider--section"><span class="xmf-divider__text">' . $text . '</span></div>';
        }
        return '<hr class="xmf-divider">';
    }

    private static function str(mixed $value): string { return is_scalar($value) || $value instanceof \Stringable ? (string) $value : ''; }
}
