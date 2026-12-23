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

use Xmf\I18n\LocaleContext;

/**
 * A single resolver's answer: a canonical tag, its legacy language folder,
 * which tier produced it, and whether the request explicitly asked for it
 * (e.g. a `?lang=` query parameter, which must win for the whole request).
 *
 * @category  Xmf\I18n\Xoops\Negotiation\LocaleCandidate
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class LocaleCandidate
{
    public function __construct(
        public string $tag,
        public string $legacyFolder,
        public string $source,
        public bool $explicit = false,
    ) {
    }

    public function toContext(): LocaleContext
    {
        return new LocaleContext($this->tag, $this->legacyFolder);
    }
}
