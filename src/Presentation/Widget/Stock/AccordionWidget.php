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
#[Widget(name: 'xmf:accordion', title: 'Accordion / FAQ', category: 'content', description: 'Collapsible content panels and FAQ sections')]
#[WidgetVariant(name: 'basic', template: 'widget/accordion/basic.tpl')]
#[WidgetVariant(name: 'faq', template: 'widget/accordion/faq.tpl')]
class AccordionWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Section Title')]
    protected string $title = '';

    #[Prop(type: 'bool', default: false, label: 'Keep multiple panels open')]
    protected bool $alwaysOpen = false;

    #[Prop(type: 'string', default: '', label: 'Item 1 Heading')]
    protected string $item1Heading = '';

    #[Prop(type: 'text', default: '', label: 'Item 1 Body')]
    protected string $item1Body = '';

    #[Prop(type: 'string', default: '', label: 'Item 2 Heading')]
    protected string $item2Heading = '';

    #[Prop(type: 'text', default: '', label: 'Item 2 Body')]
    protected string $item2Body = '';

    #[Prop(type: 'string', default: '', label: 'Item 3 Heading')]
    protected string $item3Heading = '';

    #[Prop(type: 'text', default: '', label: 'Item 3 Body')]
    protected string $item3Body = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $items = $this->resolvedProps['items'] ?? [];
        if ($items === []) {
            $items = $this->assembleItems();
        }

        return ['title' => $this->title, 'items' => $items, 'alwaysOpen' => $this->alwaysOpen];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title      = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $items      = is_array($data['items'] ?? null) ? $data['items'] : [];
        $alwaysOpen = !empty($data['alwaysOpen']);
        // Panels with the same name close each other. The browser does it, no script is needed.
        $name       = $alwaysOpen ? '' : ' name="xmf-acc-' . bin2hex(random_bytes(8)) . '"';

        $html = '<div class="xmf-accordion" style="max-width:720px;margin:2rem auto;font-family:system-ui,-apple-system,sans-serif;padding:0 1rem;">';

        if ($title !== '') {
            $html .= '<h2 class="xmf-accordion__title" style="font-size:1.75rem;font-weight:800;color:#0f172a;margin:0 0 1.5rem;text-align:center;letter-spacing:-0.025em;">' . $title . '</h2>';
        }

        foreach ($items as $item) {
            $item    = (array) $item;
            $heading = htmlspecialchars(self::str($item['heading'] ?? ''), ENT_QUOTES);
            $body    = htmlspecialchars(self::str($item['body'] ?? ''), ENT_QUOTES);
            $open    = !empty($item['open']);

            $html .= '<details class="xmf-accordion__item' . ($open ? ' xmf-accordion__item--open' : '') . '"' . $name . ($open ? ' open' : '') . ' style="border:1px solid #e2e8f0;border-radius:10px;margin-bottom:0.75rem;overflow:hidden;background:#fff;">';
            $html .= '<summary class="xmf-accordion__heading" style="padding:1rem 1.25rem;cursor:pointer;background:#f8fafc;font-size:0.95rem;font-weight:600;color:#0f172a;">' . $heading . '</summary>';
            $html .= '<div class="xmf-accordion__body" style="padding:1rem 1.25rem;font-size:0.925rem;line-height:1.7;color:#475569;border-top:1px solid #e2e8f0;">' . $body . '</div>';
            $html .= '</details>';
        }

        $html .= '</div>';

        return $html;
    }

    /** @return list<array{heading: string, body: string}> */
    private function assembleItems(): array
    {
        $items = [];
        $specs = [
            [$this->item1Heading, $this->item1Body],
            [$this->item2Heading, $this->item2Body],
            [$this->item3Heading, $this->item3Body],
        ];
        foreach ($specs as [$heading, $body]) {
            if ($heading !== '') {
                $items[] = ['heading' => $heading, 'body' => $body];
            }
        }

        return $items;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
