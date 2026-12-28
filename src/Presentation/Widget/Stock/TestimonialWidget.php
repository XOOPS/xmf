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
    name: 'xmf:testimonial',
    title: 'Testimonial',
    category: 'social',
    description: 'Customer quotes with author attribution and optional image',
)]
#[WidgetVariant(name: 'quote', template: 'widget/testimonial/quote.tpl')]
#[WidgetVariant(name: 'card', template: 'widget/testimonial/card.tpl')]
#[WidgetVariant(name: 'carousel', template: 'widget/testimonial/carousel.tpl')]
#[WidgetVariant(name: 'slider', template: 'widget/testimonial/slider.tpl')]
class TestimonialWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Author Name')]
    protected string $author = '';

    #[Prop(type: 'string', default: '', label: 'Author Role')]
    protected string $role = '';

    #[Prop(type: 'text', default: '', label: 'Testimonial Text')]
    protected string $text = '';

    #[Prop(type: 'string', default: '', label: 'Image URL (or "placeholder" for silhouette)')]
    protected string $image = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'author'        => $this->author,
            'role'          => $this->role,
            'text'          => $this->text,
            'image'         => $this->image,
            'hasImage'      => $this->image !== '',
            'isPlaceholder' => strtolower($this->image) === 'placeholder',
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $author = htmlspecialchars(self::str($data['author'] ?? ''), ENT_QUOTES);
        $role   = htmlspecialchars(self::str($data['role'] ?? ''), ENT_QUOTES);
        $text   = htmlspecialchars(self::str($data['text'] ?? ''), ENT_QUOTES);
        $image  = self::str($data['image'] ?? '');

        $imageHtml = self::buildImageHtml($image, $author);

        $html = '<div class="xmf-testimonial" style="max-width:640px;margin:1.5rem auto;padding:2.5rem;background:#fff;border-radius:16px;border:1px solid #e2e8f0;font-family:system-ui,-apple-system,sans-serif;position:relative;">';

        // Large decorative quote mark
        $html .= '<div style="position:absolute;top:1.25rem;left:1.75rem;font-size:4rem;line-height:1;color:#2563eb;opacity:0.15;font-family:Georgia,serif;pointer-events:none;">&ldquo;</div>';

        // Quote text
        $html .= '<blockquote class="xmf-testimonial__text" style="font-size:1.1rem;font-style:italic;color:#334155;line-height:1.7;margin:0 0 1.5rem;padding:0;border:none;position:relative;z-index:1;">' . $text . '</blockquote>';

        // Author info
        $html .= '<div class="xmf-testimonial__author" style="display:flex;align-items:center;gap:0.875rem;">';
        $html .= $imageHtml;
        $html .= '<div>';
        $html .= '<div class="xmf-testimonial__name" style="font-size:0.95rem;font-weight:700;color:#0f172a;">' . $author . '</div>';
        if ($role !== '') {
            $html .= '<div class="xmf-testimonial__role" style="font-size:0.825rem;color:#64748b;margin-top:0.125rem;">' . $role . '</div>';
        }
        $html .= '</div></div></div>';

        return $html;
    }

    private static function buildImageHtml(string $image, string $author): string
    {
        if ($image === '') {
            return '';
        }

        if (strtolower($image) === 'placeholder') {
            return '<span class="xmf-testimonial__image xmf-testimonial__image--placeholder" style="display:inline-flex;align-items:center;justify-content:center;width:48px;height:48px;border-radius:50%;background:#e9ecef;color:#6c757d;overflow:hidden;flex-shrink:0;" aria-hidden="true">'
                . '<svg viewBox="0 0 40 40" width="28" height="28" xmlns="http://www.w3.org/2000/svg">'
                . '<circle cx="20" cy="15" r="7" fill="currentColor"/>'
                . '<ellipse cx="20" cy="35" rx="13" ry="10" fill="currentColor"/>'
                . '</svg>'
                . '</span>';
        }

        $src = htmlspecialchars($image, ENT_QUOTES);
        return '<img src="' . $src . '" alt="' . $author . '" class="xmf-testimonial__image" style="width:48px;height:48px;border-radius:50%;object-fit:cover;flex-shrink:0;">';
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
