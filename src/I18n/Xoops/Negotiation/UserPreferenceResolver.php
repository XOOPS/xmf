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
 * Logged-in user's stored language preference. `users.user_language` does
 * not exist in the P2 schema — {@see readUserLanguage()} MUST degrade to
 * null (no notice, no exception) rather than probe a column that isn't
 * there yet; P3 adds the schema and this resolver starts producing real
 * candidates without any further change here.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\UserPreferenceResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class UserPreferenceResolver implements LocaleResolverInterface
{
    public function __construct(private readonly ?EnabledLocales $locales = null)
    {
    }

    public function name(): string
    {
        return 'user-preference';
    }

    public function priority(): int
    {
        return 30;
    }

    public function resolve(RequestContext $request): ?LocaleCandidate
    {
        if (null === $request->user) {
            return null;
        }

        try {
            $pref = self::readUserLanguage($request->user);
            if (null === $pref) {
                return null;
            }

            $candidate = ($this->locales ?? new EnabledLocales())->fromFolder($pref);
            if (null === $candidate) {
                return null;
            }

            return new LocaleCandidate($candidate->tag, $candidate->legacyFolder, $this->name(), false);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Read `user_language` from a XoopsUser-shaped object without ever
     * triggering an undefined-key notice: only calls getVar() when
     * vars()/user_language is actually present. Never throws.
     */
    public static function readUserLanguage(?object $user): ?string
    {
        if (!is_object($user) || !method_exists($user, 'getVar')) {
            return null;
        }

        try {
            if (method_exists($user, 'vars')) {
                $vars = $user->vars();
                if (!is_array($vars) || !array_key_exists('user_language', $vars)) {
                    return null;
                }
            }
            $v = $user->getVar('user_language', 'n');
        } catch (\Throwable) {
            return null;
        }

        return (is_string($v) && '' !== $v) ? $v : null;
    }
}
