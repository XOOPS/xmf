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
    name: 'xmf:table',
    title: 'Data Table',
    category: 'admin',
    description: 'Renders a simple HTML table from column/row data',
)]
#[WidgetVariant(name: 'default', template: 'widget/table/default.tpl')]
class TableWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Table Title')]
    protected string $title = '';

    #[Prop(type: 'bool', default: true, label: 'Striped rows')]
    protected bool $striped = true;

    #[Prop(type: 'bool', default: true, label: 'Hover effect')]
    protected bool $hover = true;

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'title'   => $this->title,
            'columns' => $this->resolvedProps['columns'] ?? [],
            'rows'    => $this->resolvedProps['rows'] ?? [],
            'striped' => $this->striped,
            'hover'   => $this->hover,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $columns = is_array($data['columns'] ?? null) ? $data['columns'] : [];
        $rows    = is_array($data['rows'] ?? null) ? $data['rows'] : [];
        $striped = (bool) ($data['striped'] ?? true);
        $hover   = (bool) ($data['hover'] ?? true);

        $classes = 'xmf-table';
        if ($striped) {
            $classes .= ' xmf-table--striped';
        }
        if ($hover) {
            $classes .= ' xmf-table--hover';
        }

        $html = '<table class="' . htmlspecialchars($classes, ENT_QUOTES) . '">';

        // Header
        if ($columns !== []) {
            $html .= '<thead><tr>';
            foreach ($columns as $col) {
                $html .= '<th>' . htmlspecialchars(self::str($col), ENT_QUOTES) . '</th>';
            }
            $html .= '</tr></thead>';
        }

        // Body
        $html .= '<tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ((array) $row as $cell) {
                $html .= '<td>' . htmlspecialchars(self::str($cell), ENT_QUOTES) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
