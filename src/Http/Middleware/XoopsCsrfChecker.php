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
 * XoopsCsrfChecker — checks the token with the security class of XOOPS.
 *
 *     new CsrfGuard(new XoopsCsrfChecker())
 *
 * @tier extended
 */
final readonly class XoopsCsrfChecker implements CsrfCheckerInterface
{
    /**
     * @param \XoopsSecurity|null $security null = the one of the current page
     */
    public function __construct(
        private ?\XoopsSecurity $security = null,
    ) {
    }

    /**
     * @param bool   $post  true = the token can be used once
     * @param string $token the token from the request, '' when there is none
     *
     * @return bool false without a token, and also when XOOPS is not running
     */
    public function check(bool $post, string $token): bool
    {
        // XOOPS would look for another token in the address when it gets an empty one.
        if ($token === '') {
            return false;
        }

        $security = $this->security ?? $GLOBALS['xoopsSecurity'] ?? null;

        return $security instanceof \XoopsSecurity && $security->check($post, $token);
    }
}
