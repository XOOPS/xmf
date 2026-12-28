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

namespace Xmf\Routing\Xoops;

use Xmf\Routing\Dispatch\ControllerDispatcher;
use Xmf\Routing\Exception\MethodNotAllowed;
use Xmf\Routing\Exception\RouteNotFound;
use Xmf\Routing\RouterInterface;

final class XoopsFrontController
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly ControllerDispatcher $dispatcher,
    ) {
    }

    public function run(?string $method = null, ?string $requestUri = null): bool
    {
        $method = strtoupper($method ?? (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $path = $this->extractPath($requestUri ?? (string) ($_SERVER['REQUEST_URI'] ?? '/'));

        try {
            $match = $this->router->match($method, $path);
            $result = $this->dispatcher->dispatch($match);
        } catch (RouteNotFound) {
            return false;
        } catch (MethodNotAllowed $exception) {
            if (!headers_sent()) {
                header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed', true, 405);
                if ($exception->allowedMethods !== []) {
                    header('Allow: ' . implode(', ', $exception->allowedMethods));
                }
            }

            return true;
        }

        if (is_scalar($result)) {
            echo (string) $result;
        }

        return true;
    }

    private function extractPath(string $requestUri): string
    {
        $path = parse_url($requestUri, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }
}
