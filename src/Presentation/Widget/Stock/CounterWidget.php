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
    name: 'xmf:counter',
    title: 'Counter / Stats',
    category: 'content',
    description: 'Animated counters and statistics display',
)]
#[WidgetVariant(name: 'animated', template: 'widget/counter/animated.tpl')]
#[WidgetVariant(name: 'counter-3', template: 'widget/counter/counter-3.tpl')]
#[WidgetVariant(name: 'counters-4', template: 'widget/counter/counters-4.tpl')]
#[WidgetVariant(name: 'stats', template: 'widget/counter/stats.tpl')]
class CounterWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(
        type: 'select',
        default: '',
        options: ['' => 'Default', 'dark' => 'Dark', 'primary' => 'Primary'],
        label: 'Background Style',
    )]
    protected string $bg = '';

    #[Prop(type: 'string', default: '', label: 'Counter 1 Value')]
    protected string $counter1Value = '';

    #[Prop(type: 'string', default: '', label: 'Counter 1 Label')]
    protected string $counter1Label = '';

    #[Prop(type: 'string', default: '', label: 'Counter 1 Icon Class')]
    protected string $counter1Icon = '';

    #[Prop(type: 'string', default: '', label: 'Counter 2 Value')]
    protected string $counter2Value = '';

    #[Prop(type: 'string', default: '', label: 'Counter 2 Label')]
    protected string $counter2Label = '';

    #[Prop(type: 'string', default: '', label: 'Counter 2 Icon Class')]
    protected string $counter2Icon = '';

    #[Prop(type: 'string', default: '', label: 'Counter 3 Value')]
    protected string $counter3Value = '';

    #[Prop(type: 'string', default: '', label: 'Counter 3 Label')]
    protected string $counter3Label = '';

    #[Prop(type: 'string', default: '', label: 'Counter 3 Icon Class')]
    protected string $counter3Icon = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $items = $this->resolvedProps['items'] ?? [];
        if ($items === []) {
            $items = $this->assembleItems();
        }

        return [
            'items' => $items,
            'bg'    => $this->bg,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $bg    = self::str($data['bg'] ?? '');

        $sectionBg = match ($bg) {
            'dark'    => 'background:#0f172a;color:#fff;',
            'primary' => 'background:#2563eb;color:#fff;',
            default   => 'background:#f8fafc;color:#0f172a;',
        };
        $valueColor = match ($bg) {
            'dark'    => 'color:#60a5fa;',
            'primary' => 'color:#fff;',
            default   => 'color:#2563eb;',
        };
        $labelColor = match ($bg) {
            'dark', 'primary' => 'color:rgba(255,255,255,0.7);',
            default           => 'color:#64748b;',
        };

        $html = '<div class="xmf-counter" style="' . $sectionBg . 'padding:3.5rem 2rem;font-family:system-ui,-apple-system,sans-serif;">';
        $html .= '<div style="display:flex;justify-content:center;gap:2rem;flex-wrap:wrap;max-width:960px;margin:0 auto;">';

        foreach ($items as $item) {
            $item = (array) $item;
            $value = htmlspecialchars(self::str($item['value'] ?? $item['target'] ?? '0'), ENT_QUOTES);
            $label = htmlspecialchars(self::str($item['label'] ?? ''), ENT_QUOTES);
            $icon  = htmlspecialchars(self::str($item['icon'] ?? ''), ENT_QUOTES);
            $html .= '<div class="xmf-counter__item" style="flex:1;min-width:160px;text-align:center;padding:1.5rem 1rem;">';
            if ($icon !== '') {
                $html .= '<div class="xmf-counter__icon" style="font-size:1.75rem;margin-bottom:0.75rem;' . $valueColor . '"><i class="' . $icon . '"></i></div>';
            }
            $html .= '<div class="xmf-counter__value" data-target="' . $value . '" style="font-size:2.75rem;font-weight:800;line-height:1.1;letter-spacing:-0.025em;' . $valueColor . '">' . $value . '</div>';
            $html .= '<div class="xmf-counter__label" style="font-size:0.8rem;font-weight:600;text-transform:uppercase;letter-spacing:0.1em;margin-top:0.5rem;' . $labelColor . '">' . $label . '</div>';
            $html .= '</div>';
        }

        $html .= '</div></div>';

        return $html;
    }

    /** @return list<array{value: string, label: string, icon: string}> */
    private function assembleItems(): array
    {
        $items = [];
        $specs = [
            [$this->counter1Value, $this->counter1Label, $this->counter1Icon],
            [$this->counter2Value, $this->counter2Label, $this->counter2Icon],
            [$this->counter3Value, $this->counter3Label, $this->counter3Icon],
        ];
        foreach ($specs as [$value, $label, $icon]) {
            if ($value !== '' || $label !== '') {
                $items[] = ['value' => $value, 'label' => $label, 'icon' => $icon];
            }
        }

        return $items;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
