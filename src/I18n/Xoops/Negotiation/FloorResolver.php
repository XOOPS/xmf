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
 * The unconditional final tier: en_US / english. Always answers, and its
 * candidate deliberately bypasses {@see EnabledLocales::accept()} in
 * {@see LocaleNegotiator::negotiate()} — the floor must never fail even on
 * a site where `language/english/` does not (yet) exist.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\FloorResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class FloorResolver implements LocaleResolverInterface
{
    public function name(): string
    {
        return 'floor';
    }

    public function priority(): int
    {
        return 80;
    }

    public function resolve(RequestContext $request): ?LocaleCandidate
    {
        return new LocaleCandidate('en_US', 'english', 'floor');
    }
}
