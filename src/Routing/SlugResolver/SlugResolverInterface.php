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

namespace Xmf\Routing\SlugResolver;

interface SlugResolverInterface
{
    public function resolve(string $slug): ?ResolvedSlug;

    public function publish(string $module, string $entityType, int $entityId, string $slug): void;

    public function forget(string $module, string $entityType, int $entityId): void;
}
