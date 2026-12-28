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

use Xmf\Routing\SlugResolver\SlugResolverInterface;
use Xmf\Routing\UrlGeneratorInterface;

final class LegacyUrlBridgeMiddleware
{
    public function __construct(
        private readonly SlugResolverInterface $slugs,
        private readonly UrlGeneratorInterface $urls,
        private readonly string $module,
        private readonly string $entityType,
        private readonly string $legacyPath,
        private readonly string $routeName,
        private readonly string $slugQueryParameter = 'slug',
    ) {
    }

    public function determineRedirect(string $requestUri, string $method = 'GET'): ?string
    {
        if (strtoupper($method) !== 'GET') {
            return null;
        }

        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path) || rtrim($path, '/') !== rtrim($this->legacyPath, '/')) {
            return null;
        }

        $query = parse_url($requestUri, PHP_URL_QUERY);
        if (!is_string($query) || $query === '') {
            return null;
        }

        parse_str($query, $parameters);
        $slugRaw = $parameters[$this->slugQueryParameter] ?? null;
        $slug = is_scalar($slugRaw) ? trim((string) $slugRaw) : '';
        if ($slug === '') {
            return null;
        }

        $resolved = $this->slugs->resolve($slug);
        if ($resolved === null || $resolved->module !== $this->module || $resolved->entityType !== $this->entityType) {
            return null;
        }

        $canonicalSlug = $resolved->isCanonical ? $resolved->slug : $resolved->canonicalSlug;
        if ($canonicalSlug === null || $canonicalSlug === '') {
            return null;
        }

        return $this->urls->generate($this->routeName, ['slug' => $canonicalSlug]);
    }

    public function redirectCurrentRequest(?string $requestUri = null, ?string $method = null): bool
    {
        $location = $this->determineRedirect(
            $requestUri ?? (string) ($_SERVER['REQUEST_URI'] ?? ''),
            $method ?? (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        );

        if ($location === null) {
            return false;
        }

        header('Location: ' . $location, true, 301);

        return true;
    }
}
