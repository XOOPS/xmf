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
 * One tier of the locale-negotiation chain. Implementations are consulted in
 * ascending {@see priority()} order by {@see LocaleNegotiator} and MUST NOT
 * throw — any exception is caught by the negotiator and treated as "no
 * opinion" for this tier.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\LocaleResolverInterface
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
interface LocaleResolverInterface
{
    /** Short, stable identifier used as {@see LocaleCandidate::$source}. */
    public function name(): string;

    /** Lower values are consulted first. */
    public function priority(): int;

    /**
     * Attempt to resolve a candidate locale from $request. MUST NOT throw;
     * any internal failure resolves to null (no opinion for this tier).
     */
    public function resolve(RequestContext $request): ?LocaleCandidate;
}
