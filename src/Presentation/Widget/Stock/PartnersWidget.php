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
#[Widget(name: 'xmf:partners', title: 'Partners / Logo Cloud', category: 'social', description: 'Display partner or client logos')]
#[WidgetVariant(name: 'logo-wall', template: 'widget/partners/logo-wall.tpl')]
#[WidgetVariant(name: 'logos', template: 'widget/partners/logos.tpl')]
#[WidgetVariant(name: 'strip', template: 'widget/partners/strip.tpl')]
#[WidgetVariant(name: 'partners-logos', template: 'widget/partners/partners-logos.tpl')]
class PartnersWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Title')]
    protected string $title = '';

    #[Prop(type: 'string', default: '', label: 'Logo 1 Image URL')]
    protected string $logo1Image = '';

    #[Prop(type: 'string', default: '', label: 'Logo 1 Alt Text')]
    protected string $logo1Alt = '';

    #[Prop(type: 'string', default: '', label: 'Logo 1 Link URL')]
    protected string $logo1Url = '';

    #[Prop(type: 'string', default: '', label: 'Logo 2 Image URL')]
    protected string $logo2Image = '';

    #[Prop(type: 'string', default: '', label: 'Logo 2 Alt Text')]
    protected string $logo2Alt = '';

    #[Prop(type: 'string', default: '', label: 'Logo 2 Link URL')]
    protected string $logo2Url = '';

    #[Prop(type: 'string', default: '', label: 'Logo 3 Image URL')]
    protected string $logo3Image = '';

    #[Prop(type: 'string', default: '', label: 'Logo 3 Alt Text')]
    protected string $logo3Alt = '';

    #[Prop(type: 'string', default: '', label: 'Logo 3 Link URL')]
    protected string $logo3Url = '';

    #[Prop(type: 'string', default: '', label: 'Logo 4 Image URL')]
    protected string $logo4Image = '';

    #[Prop(type: 'string', default: '', label: 'Logo 4 Alt Text')]
    protected string $logo4Alt = '';

    #[Prop(type: 'string', default: '', label: 'Logo 4 Link URL')]
    protected string $logo4Url = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $logos = $this->resolvedProps['logos'] ?? [];
        if ($logos === []) {
            $logos = $this->assembleLogos();
        }

        return ['title' => $this->title, 'logos' => $logos];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $logos = is_array($data['logos'] ?? null) ? $data['logos'] : [];

        $html = '<div class="xmf-partners" style="padding:3.5rem 2rem;font-family:system-ui,-apple-system,sans-serif;background:#fff;text-align:center;">';

        if ($title !== '') {
            $html .= '<h2 class="xmf-partners__title" style="font-size:0.85rem;font-weight:600;text-transform:uppercase;letter-spacing:0.1em;color:#64748b;margin:0 0 2rem;">' . $title . '</h2>';
        }

        $html .= '<div style="display:flex;justify-content:center;align-items:center;gap:2.5rem;flex-wrap:wrap;max-width:960px;margin:0 auto;">';
        $imgStyle = 'max-height:40px;max-width:140px;object-fit:contain;filter:grayscale(100%) opacity(0.5);transition:filter .2s;';

        foreach ($logos as $logo) {
            $logo = (array) $logo;
            $img = htmlspecialchars(self::str($logo['image'] ?? ''), ENT_QUOTES);
            $alt = htmlspecialchars(self::str($logo['alt'] ?? ''), ENT_QUOTES);
            $url = htmlspecialchars(self::str($logo['url'] ?? ''), ENT_QUOTES);

            if ($url !== '') {
                $html .= '<a href="' . $url . '" class="xmf-partners__logo" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;">';
            } else {
                $html .= '<span class="xmf-partners__logo" style="display:inline-flex;align-items:center;">';
            }
            $html .= '<img src="' . $img . '" alt="' . $alt . '" class="xmf-partners__image" style="' . $imgStyle . '">';
            $html .= $url !== '' ? '</a>' : '</span>';
        }

        $html .= '</div></div>';

        return $html;
    }

    /** @return list<array{image: string, alt: string, url: string}> */
    private function assembleLogos(): array
    {
        $logos = [];
        $specs = [
            [$this->logo1Image, $this->logo1Alt, $this->logo1Url],
            [$this->logo2Image, $this->logo2Alt, $this->logo2Url],
            [$this->logo3Image, $this->logo3Alt, $this->logo3Url],
            [$this->logo4Image, $this->logo4Alt, $this->logo4Url],
        ];
        foreach ($specs as [$image, $alt, $url]) {
            if ($image !== '') {
                $logos[] = ['image' => $image, 'alt' => $alt, 'url' => $url];
            }
        }

        return $logos;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
