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
 * The site's configured default language ($xoopsConfig['language']) — the
 * last tier before the unconditional floor.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\ConfigDefaultResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class ConfigDefaultResolver implements LocaleResolverInterface
{
    public function __construct(private readonly ?EnabledLocales $locales = null)
    {
    }

    public function name(): string
    {
        return 'config-default';
    }

    public function priority(): int
    {
        return 70;
    }

    public function resolve(RequestContext $request): ?LocaleCandidate
    {
        try {
            $folder = (string) ($request->config['language'] ?? '');
            if ('' === $folder) {
                return null;
            }

            $candidate = ($this->locales ?? new EnabledLocales())->fromFolder($folder);
            if (null === $candidate) {
                return null;
            }

            return new LocaleCandidate($candidate->tag, $candidate->legacyFolder, $this->name(), false);
        } catch (\Throwable) {
            return null;
        }
    }
}
