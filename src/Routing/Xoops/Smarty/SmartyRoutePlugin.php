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

namespace Xmf\Routing\Xoops\Smarty;

use Xmf\Container\Container;
use Xmf\Routing\UrlGeneratorInterface;

final class SmartyRoutePlugin
{
    /** @var list<string> */
    private const RESERVED_PARAMS = ['name', 'absolute'];

    public static function render(array $params, object $smarty): string
    {
        $routeNameRaw = $params['name'] ?? '';
        $routeName = is_scalar($routeNameRaw) ? (string) $routeNameRaw : '';
        if ($routeName === '') {
            return '';
        }

        $absoluteRaw = $params['absolute'] ?? false;
        $absolute = filter_var($absoluteRaw, FILTER_VALIDATE_BOOL);

        $routeParams = [];
        foreach ($params as $key => $value) {
            if (in_array($key, self::RESERVED_PARAMS, true)) {
                continue;
            }

            if (is_scalar($value)) {
                $routeParams[$key] = (string) $value;
            }
        }

        try {
            $container = Container::getInstance();
            if (!$container->has(UrlGeneratorInterface::class)) {
                return '';
            }

            /** @var UrlGeneratorInterface $urls */
            $urls = $container->get(UrlGeneratorInterface::class);

            return $urls->generate($routeName, $routeParams, $absolute);
        } catch (\Throwable) {
            return '';
        }
    }

    public static function register(object $smarty): void
    {
        if (method_exists($smarty, 'registerPlugin')) {
            $smarty->registerPlugin('function', 'route', [self::class, 'render']);
        }
    }
}
