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
    name: 'xmf:features',
    title: 'Features',
    category: 'content',
    description: 'Showcase features with icons, titles, and descriptions',
)]
#[WidgetVariant(name: '3col', template: 'widget/features/3col.tpl')]
#[WidgetVariant(name: '3col-2', template: 'widget/features/3col-2.tpl')]
#[WidgetVariant(name: 'icon-grid', template: 'widget/features/icon-grid.tpl')]
#[WidgetVariant(name: 'image-list', template: 'widget/features/image-list.tpl')]
#[WidgetVariant(name: 'three-grid', template: 'widget/features/three-grid.tpl')]
#[WidgetVariant(name: 'xfeatures', template: 'widget/features/xfeatures.tpl')]
#[WidgetVariant(name: 'icon_grid', template: 'widget/features/icon_grid.tpl')]
class FeaturesWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Section Title')]
    protected string $title = '';

    #[Prop(type: 'string', default: '', label: 'Section Subtitle')]
    protected string $subtitle = '';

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

    #[Prop(type: 'string', default: '', label: 'Feature 1 Title')]
    protected string $feature1Title = '';

    #[Prop(type: 'text', default: '', label: 'Feature 1 Description')]
    protected string $feature1Text = '';

    #[Prop(type: 'string', default: '', label: 'Feature 1 Icon Class')]
    protected string $feature1Icon = '';

    #[Prop(type: 'string', default: '', label: 'Feature 2 Title')]
    protected string $feature2Title = '';

    #[Prop(type: 'text', default: '', label: 'Feature 2 Description')]
    protected string $feature2Text = '';

    #[Prop(type: 'string', default: '', label: 'Feature 2 Icon Class')]
    protected string $feature2Icon = '';

    #[Prop(type: 'string', default: '', label: 'Feature 3 Title')]
    protected string $feature3Title = '';

    #[Prop(type: 'text', default: '', label: 'Feature 3 Description')]
    protected string $feature3Text = '';

    #[Prop(type: 'string', default: '', label: 'Feature 3 Icon Class')]
    protected string $feature3Icon = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $items = $this->resolvedProps['items'] ?? [];
        if ($items === []) {
            $items = $this->assembleItems();
        }

        return [
            'title'    => $this->title,
            'subtitle' => $this->subtitle,
            'items'    => $items,
            'bg'       => $this->bg,
            'align'    => $this->align,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title    = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $subtitle = htmlspecialchars(self::str($data['subtitle'] ?? ''), ENT_QUOTES);
        $items    = is_array($data['items'] ?? null) ? $data['items'] : [];
        $colors   = ['#2563eb', '#7c3aed', '#059669', '#d97706', '#dc2626', '#0891b2'];

        $html = '<div class="xmf-features" style="padding:4rem 2rem;font-family:system-ui,-apple-system,sans-serif;background:#fff;">';

        // Section header
        if ($title !== '' || $subtitle !== '') {
            $html .= '<div style="text-align:center;max-width:640px;margin:0 auto 3rem;">';
            if ($title !== '') {
                $html .= '<h2 class="xmf-features__heading" style="font-size:2rem;font-weight:800;color:#0f172a;margin:0 0 0.75rem;letter-spacing:-0.025em;">' . $title . '</h2>';
            }
            if ($subtitle !== '') {
                $html .= '<p style="font-size:1.1rem;color:#64748b;margin:0;line-height:1.6;">' . $subtitle . '</p>';
            }
            $html .= '</div>';
        }

        // Feature grid
        $html .= '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:2rem;max-width:1060px;margin:0 auto;">';
        foreach ($items as $idx => $item) {
            $item = (array) $item;
            $iTitle = htmlspecialchars(self::str($item['title'] ?? ''), ENT_QUOTES);
            $iText  = htmlspecialchars(self::str($item['text'] ?? ''), ENT_QUOTES);
            $iIcon  = htmlspecialchars(self::str($item['icon'] ?? ''), ENT_QUOTES);
            $color  = $colors[$idx % count($colors)];
            $letter = mb_strtoupper(mb_substr($iTitle, 0, 1));

            $html .= '<div class="xmf-features__item" style="text-align:center;padding:2rem 1.5rem;border-radius:12px;border:1px solid #e2e8f0;background:#fff;">';

            // Icon circle with colored background
            $html .= '<div class="xmf-features__icon" style="display:inline-flex;align-items:center;justify-content:center;width:56px;height:56px;border-radius:50%;background:' . $color . '15;color:' . $color . ';font-size:1.5rem;margin-bottom:1.25rem;">';
            if ($iIcon !== '') {
                $html .= '<i class="' . $iIcon . '"></i>';
            } else {
                $html .= '<span style="font-weight:700;font-size:1.25rem;">' . htmlspecialchars($letter, ENT_QUOTES) . '</span>';
            }
            $html .= '</div>';

            $html .= '<h3 class="xmf-features__title" style="font-size:1.125rem;font-weight:700;color:#0f172a;margin:0 0 0.5rem;">' . $iTitle . '</h3>';
            $html .= '<p class="xmf-features__text" style="font-size:0.925rem;color:#64748b;margin:0;line-height:1.6;">' . $iText . '</p>';
            $html .= '</div>';
        }
        $html .= '</div></div>';

        return $html;
    }

    /** @return list<array{title: string, text: string, icon: string}> */
    private function assembleItems(): array
    {
        $items = [];
        $specs = [
            [$this->feature1Title, $this->feature1Text, $this->feature1Icon],
            [$this->feature2Title, $this->feature2Text, $this->feature2Icon],
            [$this->feature3Title, $this->feature3Text, $this->feature3Icon],
        ];
        foreach ($specs as [$title, $text, $icon]) {
            if ($title !== '') {
                $items[] = ['title' => $title, 'text' => $text, 'icon' => $icon];
            }
        }

        return $items;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
