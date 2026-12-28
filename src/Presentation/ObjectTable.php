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

namespace Xmf\Presentation;

/** @tier extended  @source SmartObject  @requires PHP 8.1+ */
class ObjectTable
{
    public function __construct(private readonly \XoopsPersistableObjectHandler $handler, private readonly array $columns)
    {
    }
    public function render(): string
    {
        $objects = $this->handler->getObjects();
        $html = '<table class="xmf-table">';
        $html .= '<thead><tr>';
        foreach ($this->columns as $col) {
            $html .= '<th>' . htmlspecialchars($col, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($objects as $obj) {
            $html .= '<tr>';
            foreach ($this->columns as $col) {
                $value = $obj->getVar($col) ?? '';
                $html .= '<td>' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        return $html;
    }
}
