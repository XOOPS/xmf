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

/**
 * Display-only content card grid. Accepts pre-fetched items[].
 * The "source" prop is resolved at the widget-area/shortcode layer
 * by a DataProviderInterface — this widget does NOT query the database.
 *
 * @tier extended
 */
#[Widget(
    name: 'xmf:posts',
    title: 'Content Cards',
    category: 'content',
    description: 'Responsive grid of content cards from any data source',
)]
#[WidgetVariant(name: 'grid-3', template: 'widget/posts/grid-3.tpl')]
#[WidgetVariant(name: 'grid-3-2', template: 'widget/posts/grid-3-2.tpl')]
#[WidgetVariant(name: 'list', template: 'widget/posts/list.tpl')]
#[WidgetVariant(name: 'recent', template: 'widget/posts/recent.tpl')]
#[WidgetVariant(name: 'recent-grid', template: 'widget/posts/recent-grid.tpl')]
class PostsWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'int', default: 3, label: 'Number of items')]
    protected int $limit = 3;

    #[Prop(type: 'int', default: 3, label: 'Grid columns')]
    protected int $columns = 3;

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'items'   => $this->resolvedProps['items'] ?? [],
            'limit'   => $this->limit,
            'columns' => $this->columns,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $items   = is_array($data['items'] ?? null) ? $data['items'] : [];
        $rawCols = $data['columns'] ?? 3;
        $columns = is_numeric($rawCols) ? (int) $rawCols : 3;

        if ($items === []) {
            return '<div class="xmf-posts xmf-posts--empty"><p>No content available.</p></div>';
        }

        $html = '<div class="xmf-posts">';
        foreach ($items as $item) {
            $item = (array) $item;
            $title   = htmlspecialchars(self::str($item['title'] ?? ''), ENT_QUOTES);
            $url     = htmlspecialchars(self::str($item['url'] ?? ''), ENT_QUOTES);
            $excerpt = htmlspecialchars(self::str($item['excerpt'] ?? ''), ENT_QUOTES);

            $html .= '<div class="xmf-posts__item">';
            $html .= '<h3 class="xmf-posts__title">';
            $html .= $url !== '' ? '<a href="' . $url . '">' . $title . '</a>' : $title;
            $html .= '</h3>';
            if ($excerpt !== '') {
                $html .= '<p class="xmf-posts__excerpt">' . $excerpt . '</p>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
