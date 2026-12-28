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
 * Tree-walking renderer that composes a nested widget tree into a single RenderedWidget.
 *
 * Each node in the tree is either a widget reference or a layout wrapper:
 *   Widget:  ['widget' => 'name', 'props' => [...], 'variant' => '...']
 *   Layout:  ['layout' => 'row'|'col', 'class' => '...', 'children' => [...]]
 *
 * A failure in any single node is silently swallowed so that one broken widget
 * never prevents the rest of the composition from rendering.
 *
 * @tier extended
 */
final class WidgetComposer
{
    public function __construct(
        private readonly WidgetRenderer $renderer,
    ) {
    }

    /**
     * Compose a tree of widget references into a single RenderedWidget.
     *
     * @param list<array<string, mixed>> $tree
     */
    public function compose(array $tree): RenderedWidget
    {
        $htmlParts = [];
        $allCss    = [];
        $allJs     = [];

        foreach ($tree as $node) {
            try {
                $result = $this->renderNode($node);
                if ($result->html !== '') {
                    $htmlParts[] = $result->html;
                }
                foreach ($result->css as $css) {
                    if (!in_array($css, $allCss, true)) {
                        $allCss[] = $css;
                    }
                }
                foreach ($result->js as $js) {
                    if (!in_array($js, $allJs, true)) {
                        $allJs[] = $js;
                    }
                }
            } catch (\Throwable) {
                // One node failure must not break the composition
                continue;
            }
        }

        return new RenderedWidget(
            html: implode("\n", $htmlParts),
            css: $allCss,
            js: $allJs,
        );
    }

    /**
     * @param array<string, mixed> $node
     */
    private function renderNode(array $node): RenderedWidget
    {
        // Widget reference
        if (isset($node['widget']) && is_string($node['widget'])) {
            $rawProps = $node['props'] ?? null;
            /** @var array<string, mixed> $props */
            $props   = is_array($rawProps) ? $rawProps : [];
            $variant = isset($node['variant']) && is_string($node['variant']) ? $node['variant'] : null;

            return $this->renderer->render($node['widget'], $props, $variant);
        }

        // Layout wrapper
        if (isset($node['layout']) && is_string($node['layout'])) {
            $rawChildren = $node['children'] ?? null;
            /** @var list<array<string, mixed>> $children */
            $children    = is_array($rawChildren) ? array_values($rawChildren) : [];
            $childResult = $this->compose($children);

            $layoutClass = match ($node['layout']) {
                'row'   => 'row',
                'col'   => 'col',
                default => $node['layout'],
            };

            // Allow custom class override
            if (isset($node['class']) && is_string($node['class'])) {
                $layoutClass = $node['class'];
            }

            $html = '<div class="' . htmlspecialchars($layoutClass, ENT_QUOTES) . '">'
                . $childResult->html
                . '</div>';

            return new RenderedWidget(
                html: $html,
                css: $childResult->css,
                js: $childResult->js,
            );
        }

        return new RenderedWidget(html: '');
    }
}
