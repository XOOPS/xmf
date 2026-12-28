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
    name: 'xmf:header',
    title: 'Header / Navbar',
    category: 'layout',
    description: 'Page header with navigation links and optional CTA',
)]
#[WidgetVariant(name: 'navbar', template: 'widget/header/navbar.tpl')]
#[WidgetVariant(name: 'simple', template: 'widget/header/simple.tpl')]
#[WidgetVariant(name: 'simple-2', template: 'widget/header/simple-2.tpl')]
#[WidgetVariant(name: 'cta', template: 'widget/header/cta.tpl')]
class HeaderWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Brand Name')]
    protected string $brand = '';

    #[Prop(type: 'string', default: '', label: 'Brand URL')]
    protected string $brandUrl = '';

    #[Prop(type: 'string', default: '', label: 'CTA Text')]
    protected string $ctaText = '';

    #[Prop(type: 'string', default: '', label: 'CTA URL')]
    protected string $ctaUrl = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 1 Label')]
    protected string $nav1Label = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 1 URL')]
    protected string $nav1Url = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 2 Label')]
    protected string $nav2Label = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 2 URL')]
    protected string $nav2Url = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 3 Label')]
    protected string $nav3Label = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 3 URL')]
    protected string $nav3Url = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 4 Label')]
    protected string $nav4Label = '';

    #[Prop(type: 'string', default: '', label: 'Nav Link 4 URL')]
    protected string $nav4Url = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $links = $this->resolvedProps['links'] ?? [];
        if ($links === []) {
            $links = $this->assembleLinks();
        }

        return [
            'brand'    => $this->brand,
            'brandUrl' => $this->brandUrl,
            'links'    => $links,
            'ctaText'  => $this->ctaText,
            'ctaUrl'   => $this->ctaUrl,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $brand   = htmlspecialchars(self::str($data['brand'] ?? ''), ENT_QUOTES);
        $brandUrl = htmlspecialchars(self::str($data['brandUrl'] ?? ''), ENT_QUOTES);
        $ctaText = htmlspecialchars(self::str($data['ctaText'] ?? ''), ENT_QUOTES);
        $ctaUrl  = htmlspecialchars(self::str($data['ctaUrl'] ?? ''), ENT_QUOTES);
        $links   = is_array($data['links'] ?? null) ? $data['links'] : [];

        $html = '<nav class="xmf-header" style="display:flex;align-items:center;justify-content:space-between;padding:0 2rem;height:64px;background:#0f172a;font-family:system-ui,-apple-system,sans-serif;position:sticky;top:0;z-index:1000;">';

        // Brand
        if ($brand !== '') {
            $brandTag = $brandUrl !== '' ? 'a' : 'span';
            $hrefAttr = $brandUrl !== '' ? ' href="' . $brandUrl . '"' : '';
            $html .= '<' . $brandTag . $hrefAttr . ' class="xmf-header__brand" style="font-size:1.25rem;font-weight:700;color:#fff;text-decoration:none;letter-spacing:-0.025em;white-space:nowrap;">' . $brand . '</' . $brandTag . '>';
        }

        // Navigation links
        if ($links !== []) {
            $html .= '<div class="xmf-header__nav" style="display:flex;align-items:center;gap:0.25rem;flex-wrap:wrap;justify-content:center;flex:1;padding:0 1.5rem;">';
            foreach ($links as $link) {
                $link = (array) $link;
                $label = htmlspecialchars(self::str($link['label'] ?? ''), ENT_QUOTES);
                $url   = htmlspecialchars(self::str($link['url'] ?? ''), ENT_QUOTES);
                $html .= '<a href="' . $url . '" style="color:rgba(255,255,255,0.8);text-decoration:none;font-size:0.875rem;font-weight:500;padding:0.5rem 0.875rem;border-radius:6px;transition:color .15s;">' . $label . '</a>';
            }
            $html .= '</div>';
        }

        // CTA button
        if ($ctaText !== '' && $ctaUrl !== '') {
            $html .= '<a href="' . $ctaUrl . '" class="xmf-header__cta" style="display:inline-flex;align-items:center;padding:0.5rem 1.25rem;background:#2563eb;color:#fff;font-size:0.875rem;font-weight:600;border-radius:6px;text-decoration:none;white-space:nowrap;">' . $ctaText . '</a>';
        }

        $html .= '</nav>';

        return $html;
    }

    /** @return list<array{label: string, url: string}> */
    private function assembleLinks(): array
    {
        $links = [];
        $specs = [
            [$this->nav1Label, $this->nav1Url],
            [$this->nav2Label, $this->nav2Url],
            [$this->nav3Label, $this->nav3Url],
            [$this->nav4Label, $this->nav4Url],
        ];
        foreach ($specs as [$label, $url]) {
            if ($label !== '') {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }

        return $links;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
