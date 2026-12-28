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

namespace Xmf\Presentation\Widget;

/**
 * A widget that declares child widget references forming a composable tree.
 *
 * Implement this interface when a widget logically owns a set of child
 * widgets that should be rendered together via WidgetComposer.
 *
 * @tier extended
 */
interface ComposableWidgetInterface extends WidgetInterface
{
    /**
     * Return child widget references as a tree structure.
     *
     * Each element is one of:
     *   Widget node:  ['widget' => 'name', 'props' => [...], 'variant' => '...']
     *   Layout node:  ['layout' => 'row'|'col', 'class' => '...', 'children' => [...]]
     *
     * @return list<array<string, mixed>>
     */
    public function children(): array;
}
