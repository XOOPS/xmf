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
#[Widget(name: 'xmf:footer', title: 'Footer', category: 'layout', description: 'Page footer with links, social icons, and copyright')]
#[WidgetVariant(name: 'simple', template: 'widget/footer/simple.tpl')]
#[WidgetVariant(name: 'simple-2', template: 'widget/footer/simple-2.tpl')]
#[WidgetVariant(name: 'multi-column', template: 'widget/footer/multi-column.tpl')]
#[WidgetVariant(name: 'multi-column-2', template: 'widget/footer/multi-column-2.tpl')]
#[WidgetVariant(name: 'centered', template: 'widget/footer/centered.tpl')]
class FooterWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Copyright Text')]
    protected string $copyright = '';

    #[Prop(type: 'string', default: '', label: 'Link 1 Text')]
    protected string $link1Text = '';

    #[Prop(type: 'string', default: '', label: 'Link 1 URL')]
    protected string $link1Url = '';

    #[Prop(type: 'string', default: '', label: 'Link 2 Text')]
    protected string $link2Text = '';

    #[Prop(type: 'string', default: '', label: 'Link 2 URL')]
    protected string $link2Url = '';

    #[Prop(type: 'string', default: '', label: 'Link 3 Text')]
    protected string $link3Text = '';

    #[Prop(type: 'string', default: '', label: 'Link 3 URL')]
    protected string $link3Url = '';

    #[Prop(type: 'string', default: '', label: 'Link 4 Text')]
    protected string $link4Text = '';

    #[Prop(type: 'string', default: '', label: 'Link 4 URL')]
    protected string $link4Url = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $links = $this->resolvedProps['links'] ?? [];
        if ($links === []) {
            $links = $this->assembleLinks();
        }

        return [
            'copyright' => $this->copyright,
            'links'     => $links,
            'social'    => $this->resolvedProps['social'] ?? [],
            'columns'   => $this->resolvedProps['columns'] ?? [],
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $copy  = htmlspecialchars(self::str($data['copyright'] ?? ''), ENT_QUOTES);
        $links = is_array($data['links'] ?? null) ? $data['links'] : [];

        $html = '<footer class="xmf-footer" style="background:#0f172a;padding:2.5rem 2rem;font-family:system-ui,-apple-system,sans-serif;text-align:center;">';

        if ($links !== []) {
            $html .= '<nav class="xmf-footer__nav" style="display:flex;justify-content:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:1.5rem;">';
            foreach ($links as $link) {
                $link = (array) $link;
                $text = htmlspecialchars(self::str($link['text'] ?? $link['label'] ?? ''), ENT_QUOTES);
                $url  = htmlspecialchars(self::str($link['url'] ?? ''), ENT_QUOTES);
                $html .= '<a href="' . $url . '" class="xmf-footer__link" style="color:rgba(255,255,255,0.7);text-decoration:none;font-size:0.875rem;font-weight:500;padding:0.375rem 0.75rem;border-radius:6px;">' . $text . '</a>';
            }
            $html .= '</nav>';
        }

        if ($copy !== '') {
            $html .= '<div style="border-top:1px solid rgba(255,255,255,0.1);padding-top:1.5rem;">';
            $html .= '<p class="xmf-footer__copyright" style="color:rgba(255,255,255,0.4);font-size:0.8rem;margin:0;">' . $copy . '</p>';
            $html .= '</div>';
        }

        $html .= '</footer>';

        return $html;
    }

    /** @return list<array{text: string, url: string}> */
    private function assembleLinks(): array
    {
        $links = [];
        $specs = [
            [$this->link1Text, $this->link1Url],
            [$this->link2Text, $this->link2Url],
            [$this->link3Text, $this->link3Url],
            [$this->link4Text, $this->link4Url],
        ];
        foreach ($specs as [$text, $url]) {
            if ($text !== '') {
                $links[] = ['text' => $text, 'url' => $url];
            }
        }

        return $links;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
