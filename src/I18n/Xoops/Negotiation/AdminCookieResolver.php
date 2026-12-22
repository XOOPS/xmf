<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\I18n\Xoops\Negotiation;

/**
 * Admin-only `xoops_admin_lang` cookie. A distinct class (rather than a
 * parameterised {@see CookieResolver}) so {@see name()}/{@see priority()}
 * are unambiguous when both chains are inspected side by side, and so the
 * frontend `xoops_lang` cookie never bleeds into the admin chain.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\AdminCookieResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class AdminCookieResolver implements LocaleResolverInterface
{
    public function __construct(
        private readonly string $name = 'xoops_admin_lang',
        private readonly ?EnabledLocales $locales = null,
    ) {
    }

    public function name(): string
    {
        return 'admin-cookie';
    }

    public function priority(): int
    {
        return 50;
    }

    public function resolve(RequestContext $request): ?LocaleCandidate
    {
        try {
            $raw = $request->cookie[$this->name] ?? null;
            if (!is_string($raw) || '' === $raw || strlen($raw) > 35) {
                return null;
            }
            if (1 !== preg_match('/^[A-Za-z0-9_-]{2,35}\z/', $raw)) {
                return null;
            }

            $enabled   = $this->locales ?? new EnabledLocales();
            $candidate = $enabled->fromFolder($raw) ?? $enabled->fromTag($raw);
            if (null === $candidate) {
                return null;
            }

            return new LocaleCandidate($candidate->tag, $candidate->legacyFolder, $this->name(), false);
        } catch (\Throwable) {
            return null;
        }
    }
}
