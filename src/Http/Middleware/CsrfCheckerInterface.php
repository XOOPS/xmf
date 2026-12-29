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
 * unit-testable without a live XOOPS install. On a XOOPS site, use
 * `XoopsCsrfChecker`, which asks `$GLOBALS['xoopsSecurity']`.
 *
 * @tier extended
 */
interface CsrfCheckerInterface
{
    /**
     * @param bool   $post  true = the token can be used once
     * @param string $token the token from the request, '' when there is none
     *
     * @return bool true when the token is valid
     */
    public function check(bool $post, string $token): bool;
}
