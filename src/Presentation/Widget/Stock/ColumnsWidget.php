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
    name: 'xmf:columns',
    title: 'Columns Layout',
    category: 'layout',
    description: 'Multi-column layout sections (2-column, 3-column, sidebar)',
)]
#[WidgetVariant(name: '2col', template: 'widget/columns/2col.tpl')]
#[WidgetVariant(name: '3col', template: 'widget/columns/3col.tpl')]
#[WidgetVariant(name: 'sidebar-right', template: 'widget/columns/sidebar-right.tpl')]
#[WidgetVariant(name: 'two-column', template: 'widget/columns/two-column.tpl')]
#[WidgetVariant(name: 'columns-2', template: 'widget/columns/columns-2.tpl')]
#[WidgetVariant(name: 'columns-2col', template: 'widget/columns/columns-2col.tpl')]
class ColumnsWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(
        type: 'select',
        default: '2col',
        options: ['2col' => '2 Columns', '3col' => '3 Columns', 'sidebar' => 'Sidebar Right'],
        label: 'Layout',
    )]
    protected string $layout = '2col';

    #[Prop(type: 'text', default: '', label: 'Column 1 Content')]
    protected string $col1Content = '';

    #[Prop(type: 'text', default: '', label: 'Column 2 Content')]
    protected string $col2Content = '';

    #[Prop(type: 'text', default: '', label: 'Column 3 Content')]
    protected string $col3Content = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $columns = $this->resolvedProps['columns'] ?? [];
        if ($columns === []) {
            $columns = $this->assembleColumns();
        }

        return [
            'layout'  => $this->layout,
            'columns' => $columns,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $columns = is_array($data['columns'] ?? null) ? $data['columns'] : [];
        $layout  = htmlspecialchars(self::str($data['layout'] ?? '2col'), ENT_QUOTES);

        $html = '<div class="xmf-columns xmf-columns--' . $layout . '">';
        foreach ($columns as $i => $col) {
            $col = (array) $col;
            $content = self::str($col['content'] ?? '');
            $html .= '<div class="xmf-columns__col">' . $content . '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    /** @return list<array{content: string}> */
    private function assembleColumns(): array
    {
        $columns = [];
        foreach ([$this->col1Content, $this->col2Content, $this->col3Content] as $content) {
            if ($content !== '') {
                $columns[] = ['content' => $content];
            }
        }

        return $columns;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
