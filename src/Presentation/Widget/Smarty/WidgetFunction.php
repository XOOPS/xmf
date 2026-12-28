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

namespace Xmf\Presentation\Widget\Smarty;

use Xmf\Container\Container;
use Xmf\Presentation\Widget\WidgetRenderer;

/**
 * Smarty function: <{widget name="mod:widget" [variant="grid"] [prop=value ...]}>
 *
 * Bridges Smarty templates to the WidgetRenderer pipeline.
 *
 * Reserved params (not forwarded as props):
 *   name    - (required) Widget name to render
 *   variant - Optional variant name
 *
 * All other params are passed as widget props.
 *
 * @tier extended
 */
final class WidgetFunction
{
    /** @var list<string> */
    private const RESERVED_PARAMS = ['name', 'variant'];

    /**
     * Smarty function callback.
     *
     * @param array<string, mixed> $params
     * @param object $smarty Smarty template instance
     * @return string Rendered widget HTML
     */
    public static function render(array $params, object $smarty): string
    {
        $nameRaw = $params['name'] ?? '';
        $name = is_scalar($nameRaw) ? (string) $nameRaw : '';
        if ($name === '') {
            return '<!-- widget: missing "name" parameter -->';
        }

        $variantRaw = $params['variant'] ?? null;
        $variant = is_scalar($variantRaw) ? (string) $variantRaw : null;

        // Extract props (everything except reserved params)
        $props = [];
        foreach ($params as $key => $value) {
            if (!in_array($key, self::RESERVED_PARAMS, true)) {
                $props[$key] = $value;
            }
        }

        try {
            $container = Container::getInstance();
            if (!$container->has(WidgetRenderer::class)) {
                return '<!-- widget: WidgetRenderer not registered in container -->';
            }

            /** @var WidgetRenderer $renderer */
            $renderer = $container->get(WidgetRenderer::class);
            $result = $renderer->render($name, $props, $variant);

            return $result->html;
        } catch (\Throwable $e) {
            return '<!-- widget error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES) . ' -->';
        }
    }
}
