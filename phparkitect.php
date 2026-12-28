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

use Arkitect\ClassSet;
use Arkitect\CLI\Config;
use Arkitect\RuleBuilders\Architecture\Architecture;

return static function (Config $config): void {
    $routingClassSet = ClassSet::fromDir(__DIR__ . '/src/Routing');

    $routingLayers = Architecture::withComponents()
        ->component('Core')->definedBy(
            'Xmf\Routing\Route',
            'Xmf\Routing\RouteContext',
            'Xmf\Routing\RouteMatch',
            'Xmf\Routing\RouteRegistrarInterface',
            'Xmf\Routing\RouterInterface',
            'Xmf\Routing\RouteScope',
            'Xmf\Routing\UrlGeneratorInterface',
            'Xmf\Routing\Dispatch\ArgumentResolverInterface',
            'Xmf\Routing\Dispatch\ControllerDispatcher',
            'Xmf\Routing\Dispatch\NamedArgumentResolver',
            'Xmf\Routing\Exception\MethodNotAllowed',
            'Xmf\Routing\Exception\MissingRouteParameter',
            'Xmf\Routing\Exception\RouteConflict',
            'Xmf\Routing\Exception\RouteNotFound',
            'Xmf\Routing\Matcher\ArrayRouter',
            'Xmf\Routing\Support\ReservedPathRegistry',
        )
        ->component('SlugResolver')->definedBy(
            'Xmf\Routing\SlugResolver\CachedSlugResolver',
            'Xmf\Routing\SlugResolver\DbSlugResolver',
            'Xmf\Routing\SlugResolver\ResolvedSlug',
            'Xmf\Routing\SlugResolver\SlugResolverInterface',
            'Xmf\Routing\SlugResolver\Exception\SlugCollisionException',
        )
        ->component('XoopsAdapter')->definedBy(
            'Xmf\Routing\Xoops\LegacyUrlBridgeMiddleware',
            'Xmf\Routing\Xoops\XoopsFrontController',
            'Xmf\Routing\Xoops\XoopsServiceProvider',
            'Xmf\Routing\Xoops\Smarty\SmartyRoutePlugin',
        )
        ->where('Core')->shouldNotDependOnAnyComponent()
        ->where('SlugResolver')->shouldNotDependOnAnyComponent()
        ->where('XoopsAdapter')->mayDependOnComponents('Core', 'SlugResolver')
        ->rules();

    $config->add($routingClassSet, ...iterator_to_array($routingLayers));
};
