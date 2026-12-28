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
#[Widget(
    name: 'xmf:stat_card',
    title: 'Stat Card',
    category: 'admin',
    description: 'Displays a statistic with title, value, optional icon and link',
)]
#[WidgetVariant(name: 'default', template: 'widget/stat_card/default.tpl')]
class StatCardWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Title')]
    protected string $cardTitle = '';

    #[Prop(type: 'string', default: '0', label: 'Value')]
    protected string $value = '0';

    #[Prop(type: 'string', default: '', label: 'Icon CSS class')]
    protected string $icon = '';

    #[Prop(type: 'string', default: '', label: 'Link URL')]
    protected string $link = '';

    #[Prop(
        type: 'select',
        default: 'primary',
        options: ['primary' => 'primary', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'info' => 'info'],
        label: 'Color tone',
    )]
    protected string $tone = 'primary';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'cardTitle' => $this->cardTitle,
            'value'     => $this->value,
            'icon'      => $this->icon,
            'link'      => $this->link,
            'tone'      => $this->tone,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $tone  = htmlspecialchars(self::str($data['tone'] ?? 'primary'), ENT_QUOTES);
        $title = htmlspecialchars(self::str($data['cardTitle'] ?? ''), ENT_QUOTES);
        $value = htmlspecialchars(self::str($data['value'] ?? '0'), ENT_QUOTES);
        $icon  = self::str($data['icon'] ?? '');
        $link  = self::str($data['link'] ?? '');

        $iconHtml  = $icon !== '' ? '<i class="' . htmlspecialchars($icon, ENT_QUOTES) . '"></i> ' : '';
        $valueHtml = $link !== ''
            ? '<a href="' . htmlspecialchars($link, ENT_QUOTES) . '">' . $value . '</a>'
            : $value;

        return '<div class="xmf-stat-card xmf-stat-card--' . $tone . '">'
            . '<div class="xmf-stat-card__body">'
            . '<h5 class="xmf-stat-card__title">' . $iconHtml . $title . '</h5>'
            . '<p class="xmf-stat-card__value">' . $valueHtml . '</p>'
            . '</div></div>';
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
