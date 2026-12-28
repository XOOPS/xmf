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
    name: 'xmf:hero',
    title: 'Hero Banner',
    category: 'layout',
    description: 'Full-width hero section with heading, subheading, and call-to-action',
)]
#[WidgetVariant(name: 'centered', template: 'widget/hero/centered.tpl')]
#[WidgetVariant(name: 'fullscreen', template: 'widget/hero/fullscreen.tpl')]
#[WidgetVariant(name: 'video', template: 'widget/hero/video.tpl')]
#[WidgetVariant(name: 'full-width', template: 'widget/hero/full-width.tpl')]
#[WidgetVariant(name: 'centered-2', template: 'widget/hero/centered-2.tpl')]
#[WidgetVariant(name: 'xhero', template: 'widget/hero/xhero.tpl')]
class HeroWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Heading')]
    protected string $heading = '';

    #[Prop(type: 'string', default: '', label: 'Subheading')]
    protected string $subheading = '';

    #[Prop(type: 'string', default: '', label: 'CTA Button Text')]
    protected string $ctaText = '';

    #[Prop(type: 'string', default: '', label: 'CTA Button URL')]
    protected string $ctaUrl = '';

    #[Prop(type: 'string', default: '', label: 'Background Image URL')]
    protected string $bgImage = '';

    #[Prop(
        type: 'select',
        default: '',
        options: ['' => 'Default', 'light' => 'Light', 'dark' => 'Dark', 'muted' => 'Muted'],
        label: 'Background Style',
    )]
    protected string $bg = '';

    #[Prop(
        type: 'select',
        default: 'center',
        options: ['' => 'Default', 'start' => 'Left', 'center' => 'Center', 'end' => 'Right'],
        label: 'Text Alignment',
    )]
    protected string $align = 'center';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'heading'    => $this->heading,
            'subheading' => $this->subheading,
            'ctaText'    => $this->ctaText,
            'ctaUrl'     => $this->ctaUrl,
            'bgImage'    => $this->bgImage,
            'bg'         => $this->bg,
            'align'      => $this->align,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $heading = htmlspecialchars(self::str($data['heading'] ?? ''), ENT_QUOTES);
        $sub     = htmlspecialchars(self::str($data['subheading'] ?? ''), ENT_QUOTES);
        $ctaText = htmlspecialchars(self::str($data['ctaText'] ?? ''), ENT_QUOTES);
        $ctaUrl  = htmlspecialchars(self::str($data['ctaUrl'] ?? ''), ENT_QUOTES);
        $bgImage = htmlspecialchars(self::str($data['bgImage'] ?? ''), ENT_QUOTES);
        $align   = self::str($data['align'] ?? 'center');

        $textAlign = match ($align) {
            'start' => 'text-align:left;',
            'end'   => 'text-align:right;',
            default => 'text-align:center;',
        };

        // Background: image with overlay, or gradient fallback
        $bgStyle = $bgImage !== ''
            ? 'background:linear-gradient(rgba(15,23,42,0.7),rgba(15,23,42,0.7)),url(' . $bgImage . ') center/cover no-repeat;'
            : 'background:linear-gradient(135deg,#0f172a 0%,#1e293b 50%,#0f172a 100%);';

        $html = '<div class="xmf-hero" style="' . $bgStyle . 'padding:5rem 2rem;' . $textAlign . 'font-family:system-ui,-apple-system,sans-serif;position:relative;min-height:400px;display:flex;align-items:center;justify-content:center;">';
        $html .= '<div style="max-width:720px;width:100%;' . ($align === 'center' ? 'margin:0 auto;' : '') . '">';

        $html .= '<h1 class="xmf-hero__heading" style="font-size:3rem;font-weight:800;color:#fff;margin:0 0 1rem;line-height:1.15;letter-spacing:-0.025em;">' . $heading . '</h1>';

        if ($sub !== '') {
            $html .= '<p class="xmf-hero__subheading" style="font-size:1.2rem;color:rgba(255,255,255,0.75);margin:0 0 2rem;line-height:1.6;">' . $sub . '</p>';
        }

        if ($ctaText !== '' && $ctaUrl !== '') {
            $html .= '<a href="' . $ctaUrl . '" class="xmf-hero__cta" style="display:inline-block;padding:0.875rem 2.25rem;background:#2563eb;color:#fff;font-size:1rem;font-weight:600;border-radius:50px;text-decoration:none;letter-spacing:0.01em;">' . $ctaText . '</a>';
        }

        $html .= '</div></div>';

        return $html;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
