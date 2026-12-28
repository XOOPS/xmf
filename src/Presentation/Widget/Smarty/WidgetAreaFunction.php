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
use Xmf\Presentation\Widget\WidgetAreaManager;

/**
 * Smarty function: <{widget_area name="sidebar-left" [page="index"] [module="xmfblog"]}>
 *
 * Renders all widgets placed in the named area, ordered by weight.
 *
 * Params:
 *   name   - (required) Area name to render
 *   page   - (optional) Page filter
 *   module - (optional) Module filter
 *
 * @tier extended
 */
final class WidgetAreaFunction
{
    /**
     * Smarty function callback.
     *
     * @param array<string, mixed> $params
     * @param object $smarty Smarty template instance
     * @return string Rendered area HTML
     */
    public static function render(array $params, object $smarty): string
    {
        $nameRaw = $params['name'] ?? '';
        $name = is_scalar($nameRaw) ? (string) $nameRaw : '';
        if ($name === '') {
            return '<!-- widget_area: missing "name" parameter -->';
        }

        $pageRaw = $params['page'] ?? null;
        $page = (is_scalar($pageRaw) && (string) $pageRaw !== '') ? (string) $pageRaw : null;

        $moduleRaw = $params['module'] ?? null;
        $module = (is_scalar($moduleRaw) && (string) $moduleRaw !== '') ? (string) $moduleRaw : null;

        try {
            $container = Container::getInstance();
            if (!$container->has(WidgetAreaManager::class)) {
                return '<!-- widget_area: WidgetAreaManager not registered in container -->';
            }

            /** @var WidgetAreaManager $manager */
            $manager = $container->get(WidgetAreaManager::class);
            $result = $manager->render($name, $page, $module);

            return $result->html;
        } catch (\Throwable $e) {
            return '<!-- widget_area error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES) . ' -->';
        }
    }
}
