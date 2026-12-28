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
    name: 'xmf:cta',
    title: 'Call to Action',
    category: 'marketing',
    description: 'Conversion-focused banner with heading and action button',
)]
#[WidgetVariant(name: 'banner', template: 'widget/cta/banner.tpl')]
#[WidgetVariant(name: 'centered', template: 'widget/cta/centered.tpl')]
#[WidgetVariant(name: 'simple', template: 'widget/cta/simple.tpl')]
#[WidgetVariant(name: 'basic', template: 'widget/cta/basic.tpl')]
#[WidgetVariant(name: 'parallax', template: 'widget/cta/parallax.tpl')]
#[WidgetVariant(name: 'cta0', template: 'widget/cta/cta0.tpl')]
class CtaWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Heading')]
    protected string $heading = '';

    #[Prop(type: 'string', default: '', label: 'Description')]
    protected string $description = '';

    #[Prop(type: 'string', default: '', label: 'Button Text')]
    protected string $buttonText = '';

    #[Prop(type: 'string', default: '', label: 'Button URL')]
    protected string $buttonUrl = '';

    #[Prop(type: 'string', default: '', label: 'Background Image URL')]
    protected string $bgImage = '';

    #[Prop(
        type: 'select',
        default: '',
        options: ['' => 'Default', 'light' => 'Light', 'dark' => 'Dark', 'primary' => 'Primary'],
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
            'heading'     => $this->heading,
            'description' => $this->description,
            'buttonText'  => $this->buttonText,
            'buttonUrl'   => $this->buttonUrl,
            'bgImage'     => $this->bgImage,
            'bg'          => $this->bg,
            'align'       => $this->align,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $heading    = htmlspecialchars(self::str($data['heading'] ?? ''), ENT_QUOTES);
        $desc       = htmlspecialchars(self::str($data['description'] ?? ''), ENT_QUOTES);
        $buttonText = htmlspecialchars(self::str($data['buttonText'] ?? ''), ENT_QUOTES);
        $buttonUrl  = htmlspecialchars(self::str($data['buttonUrl'] ?? ''), ENT_QUOTES);
        $bgImage    = htmlspecialchars(self::str($data['bgImage'] ?? ''), ENT_QUOTES);
        $bg         = self::str($data['bg'] ?? '');

        $bgStyle = match ($bg) {
            'dark'    => 'background:#0f172a;color:#fff;',
            'primary' => 'background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;',
            'light'   => 'background:#f8fafc;color:#0f172a;',
            default   => 'background:linear-gradient(135deg,#2563eb 0%,#7c3aed 100%);color:#fff;',
        };
        if ($bgImage !== '') {
            $bgStyle = 'background:linear-gradient(rgba(37,99,235,0.85),rgba(124,58,237,0.85)),url(' . $bgImage . ') center/cover no-repeat;color:#fff;';
        }

        $textColor = str_contains($bgStyle, 'color:#fff') ? '#fff' : '#0f172a';
        $descColor = $textColor === '#fff' ? 'rgba(255,255,255,0.8)' : '#64748b';
        $btnBg     = $textColor === '#fff' ? '#fff' : '#2563eb';
        $btnColor  = $textColor === '#fff' ? '#2563eb' : '#fff';

        $html = '<div class="xmf-cta" style="' . $bgStyle . 'padding:4.5rem 2rem;text-align:center;font-family:system-ui,-apple-system,sans-serif;">';
        $html .= '<div style="max-width:640px;margin:0 auto;">';
        $html .= '<h2 class="xmf-cta__heading" style="font-size:2.25rem;font-weight:800;margin:0 0 1rem;color:' . $textColor . ';letter-spacing:-0.025em;">' . $heading . '</h2>';

        if ($desc !== '') {
            $html .= '<p class="xmf-cta__description" style="font-size:1.1rem;color:' . $descColor . ';margin:0 0 2rem;line-height:1.6;">' . $desc . '</p>';
        }

        if ($buttonText !== '' && $buttonUrl !== '') {
            $html .= '<a href="' . $buttonUrl . '" class="xmf-cta__button" style="display:inline-block;padding:0.875rem 2.25rem;background:' . $btnBg . ';color:' . $btnColor . ';font-size:1rem;font-weight:600;border-radius:50px;text-decoration:none;">' . $buttonText . '</a>';
        }

        $html .= '</div></div>';

        return $html;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
