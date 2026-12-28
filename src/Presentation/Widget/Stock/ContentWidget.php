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
#[Widget(name: 'xmf:content', title: 'Content Section', category: 'content', description: 'Text and image content sections')]
#[WidgetVariant(name: 'about', template: 'widget/content/about.tpl')]
#[WidgetVariant(name: 'split', template: 'widget/content/split.tpl')]
#[WidgetVariant(name: '2col', template: 'widget/content/2col.tpl')]
#[WidgetVariant(name: 'text-image', template: 'widget/content/text-image.tpl')]
#[WidgetVariant(name: 'blog-grid', template: 'widget/content/blog-grid.tpl')]
class ContentWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Title')]
    protected string $title = '';

    #[Prop(type: 'string', default: '', label: 'Subtitle')]
    protected string $subtitle = '';

    #[Prop(type: 'text', default: '', label: 'Body Text')]
    protected string $text = '';

    #[Prop(type: 'string', default: '', label: 'Image URL')]
    protected string $image = '';

    #[Prop(type: 'select', default: 'right', options: ['left' => 'Left', 'right' => 'Right'], label: 'Image Position')]
    protected string $imagePosition = 'right';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return ['title' => $this->title, 'subtitle' => $this->subtitle, 'text' => $this->text, 'image' => $this->image, 'imagePosition' => $this->imagePosition];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $text  = htmlspecialchars(self::str($data['text'] ?? ''), ENT_QUOTES);
        $html  = '<div class="xmf-content">';
        if ($title !== '') { $html .= '<h2 class="xmf-content__title">' . $title . '</h2>'; }
        if ($text !== '') { $html .= '<div class="xmf-content__text">' . $text . '</div>'; }
        $html .= '</div>';
        return $html;
    }

    private static function str(mixed $value): string { return is_scalar($value) || $value instanceof \Stringable ? (string) $value : ''; }
}
