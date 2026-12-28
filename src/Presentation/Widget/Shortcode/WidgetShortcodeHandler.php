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

namespace Xmf\Presentation\Widget\Shortcode;

use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;
use Xmf\Shortcode\ShortcodeEngine;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * Registers the [xmf] shortcode handler for widget embedding in content.
 *
 * Syntax:
 *   [xmf name="xmfblog:recent_posts" limit="5" variant="grid" /]
 *   [xmf name="starter:hero" title="Hello"]Optional content[/xmf]
 *
 * The 'name' parameter is required. 'variant' is extracted and passed separately.
 * All other parameters become widget props.
 *
 * Unknown widget names preserve the shortcode text for editor visibility.
 * Known widgets that render empty replace the shortcode with nothing (intentional).
 *
 * @tier extended
 */
final class WidgetShortcodeHandler
{
    public function __construct(
        private readonly WidgetRenderer $renderer,
        private readonly WidgetRegistry $registry,
    ) {
    }

    /**
     * Register the [xmf] shortcode handler with the engine.
     */
    public function register(ShortcodeEngine $engine): void
    {
        $engine->addHandler('xmf', $this->handle(...));
    }

    /**
     * Handle a single [xmf] shortcode.
     */
    private function handle(ShortcodeInterface $shortcode): string
    {
        $name = $shortcode->getParameter('name');
        if ($name === null || $name === '') {
            return self::reconstructShortcodeText($shortcode);
        }

        // Unknown widget: preserve shortcode text for the editor
        if (!$this->registry->has($name)) {
            return self::reconstructShortcodeText($shortcode);
        }

        // Build props from parameters (exclude reserved keys)
        $params = $shortcode->getParameters();
        unset($params['name']);

        $variant = null;
        if (isset($params['variant'])) {
            $variant = $params['variant'];
            unset($params['variant']);
        }

        // If enclosing content provided, pass as 'content' prop
        $content = $shortcode->getContent();
        if ($content !== null && $content !== '') {
            $params['content'] = $content;
        }

        try {
            $result = $this->renderer->render($name, $params, $variant);
            return $result->html;
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Reconstruct the original shortcode text from its components.
     *
     * ShortcodeInterface does not guarantee a getShortcodeText() method,
     * so we rebuild the text from name, parameters, and content.
     */
    private static function reconstructShortcodeText(ShortcodeInterface $shortcode): string
    {
        $parts = '[' . $shortcode->getName();

        foreach ($shortcode->getParameters() as $key => $value) {
            if ($value === null) {
                $parts .= ' ' . $key;
            } else {
                $parts .= ' ' . $key . '="' . $value . '"';
            }
        }

        $content = $shortcode->getContent();
        if ($content === null) {
            $parts .= ' /]';
        } else {
            $parts .= ']' . $content . '[/' . $shortcode->getName() . ']';
        }

        return $parts;
    }
}
