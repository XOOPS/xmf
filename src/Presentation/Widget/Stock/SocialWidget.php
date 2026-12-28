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
#[Widget(name: 'xmf:social', title: 'Social Links', category: 'social', description: 'Social media icon and button links')]
#[WidgetVariant(name: 'icons', template: 'widget/social/icons.tpl')]
#[WidgetVariant(name: 'buttons', template: 'widget/social/buttons.tpl')]
#[WidgetVariant(name: 'links', template: 'widget/social/links.tpl')]
#[WidgetVariant(name: 'social-icons', template: 'widget/social/social-icons.tpl')]
#[WidgetVariant(name: 'social-icons-2', template: 'widget/social/social-icons-2.tpl')]
class SocialWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Link 1 Label')]
    protected string $link1Label = '';

    #[Prop(type: 'string', default: '', label: 'Link 1 URL')]
    protected string $link1Url = '';

    #[Prop(type: 'string', default: '', label: 'Link 1 Icon Class')]
    protected string $link1Icon = '';

    #[Prop(type: 'string', default: '', label: 'Link 2 Label')]
    protected string $link2Label = '';

    #[Prop(type: 'string', default: '', label: 'Link 2 URL')]
    protected string $link2Url = '';

    #[Prop(type: 'string', default: '', label: 'Link 2 Icon Class')]
    protected string $link2Icon = '';

    #[Prop(type: 'string', default: '', label: 'Link 3 Label')]
    protected string $link3Label = '';

    #[Prop(type: 'string', default: '', label: 'Link 3 URL')]
    protected string $link3Url = '';

    #[Prop(type: 'string', default: '', label: 'Link 3 Icon Class')]
    protected string $link3Icon = '';

    #[Prop(type: 'string', default: '', label: 'Link 4 Label')]
    protected string $link4Label = '';

    #[Prop(type: 'string', default: '', label: 'Link 4 URL')]
    protected string $link4Url = '';

    #[Prop(type: 'string', default: '', label: 'Link 4 Icon Class')]
    protected string $link4Icon = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $items = $this->resolvedProps['items'] ?? [];
        if ($items === []) {
            $items = $this->assembleItems();
        }

        return ['items' => $items];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        $html = '<div class="xmf-social" style="display:flex;justify-content:center;align-items:center;gap:0.75rem;flex-wrap:wrap;padding:2rem 1.5rem;font-family:system-ui,-apple-system,sans-serif;">';
        foreach ($items as $item) {
            $item  = (array) $item;
            $url   = htmlspecialchars(self::str($item['url'] ?? ''), ENT_QUOTES);
            $label = htmlspecialchars(self::str($item['label'] ?? $item['platform'] ?? ''), ENT_QUOTES);
            $icon  = htmlspecialchars(self::str($item['icon'] ?? ''), ENT_QUOTES);

            $html .= '<a href="' . $url . '" class="xmf-social__link" title="' . $label . '" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:0.5rem;padding:0.625rem 1.25rem;background:#f1f5f9;color:#334155;border-radius:50px;text-decoration:none;font-size:0.875rem;font-weight:500;border:1px solid #e2e8f0;">';
            if ($icon !== '') {
                $html .= '<i class="' . $icon . '" style="font-size:1.1rem;"></i>';
            }
            $html .= '<span>' . $label . '</span>';
            $html .= '</a>';
        }
        $html .= '</div>';

        return $html;
    }

    /** @return list<array{label: string, url: string, icon: string}> */
    private function assembleItems(): array
    {
        $items = [];
        $specs = [
            [$this->link1Label, $this->link1Url, $this->link1Icon],
            [$this->link2Label, $this->link2Url, $this->link2Icon],
            [$this->link3Label, $this->link3Url, $this->link3Icon],
            [$this->link4Label, $this->link4Url, $this->link4Icon],
        ];
        foreach ($specs as [$label, $url, $icon]) {
            if ($label !== '' || $url !== '') {
                $items[] = ['label' => $label, 'url' => $url, 'icon' => $icon];
            }
        }

        return $items;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
