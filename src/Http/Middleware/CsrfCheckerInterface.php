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

namespace Xmf\Http\Middleware;

/**
 * CsrfCheckerInterface — the minimal contract CsrfGuard depends on, so it is
 * unit-testable without a live XOOPS install. `\XoopsSecurity` already
 * exposes a compatible `check(bool $post, string $token): bool` signature
 * and satisfies this interface as-is.
 *
 * @tier extended
 */
interface CsrfCheckerInterface
{
    public function check(bool $post, string $token): bool;
}
