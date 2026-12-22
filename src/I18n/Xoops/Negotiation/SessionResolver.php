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
 * Frontend session-stored preference. Inert in Phase A by construction —
 * {@see RequestContext::$hasSession} is false before session_start()
 * (common.php:275/279/281), so this resolver always answers null there.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\SessionResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class SessionResolver implements LocaleResolverInterface
{
    private const KEY = 'xoops_lang';

    public function __construct(private readonly ?EnabledLocales $locales = null)
    {
    }

    public function name(): string
    {
        return 'session';
    }

    public function priority(): int
    {
        return 40;
    }

    public function resolve(RequestContext $request): ?LocaleCandidate
    {
        if (!$request->hasSession) {
            return null;
        }

        try {
            $raw = $request->session[self::KEY] ?? null;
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
