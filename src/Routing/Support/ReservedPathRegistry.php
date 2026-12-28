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

namespace Xmf\Routing\Support;

final readonly class ReservedPathRegistry
{
    /**
     * @param list<string>|null $prefixes
     * @param list<string>|null $exactPaths
     */
    public function __construct(
        private ?array $prefixes = null,
        private ?array $exactPaths = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public function prefixes(): array
    {
        return $this->prefixes ?? [
            '/modules',
            '/admin',
            '/uploads',
            '/themes',
            '/include',
            '/class',
            '/kernel',
            '/language',
            '/cache',
            '/templates_c',
        ];
    }

    /**
     * @return list<string>
     */
    public function exactPaths(): array
    {
        return $this->exactPaths ?? [
            '/index.php',
            '/userinfo.php',
            '/register.php',
            '/search.php',
            '/notifications.php',
            '/mainfile.php',
        ];
    }

    public function isReserved(string $path): bool
    {
        $normalized = $this->normalizePath($path);

        foreach ($this->exactPaths() as $reserved) {
            if ($normalized === $reserved) {
                return true;
            }
        }

        foreach ($this->prefixes() as $reservedPrefix) {
            if ($normalized === $reservedPrefix || str_starts_with($normalized, $reservedPrefix . '/')) {
                return true;
            }
        }

        return false;
    }

    private function normalizePath(string $path): string
    {
        $normalized = parse_url($path, PHP_URL_PATH);
        $normalized = is_string($normalized) && $normalized !== '' ? $normalized : '/';
        $normalized = '/' . ltrim($normalized, '/');

        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        return $normalized;
    }
}
