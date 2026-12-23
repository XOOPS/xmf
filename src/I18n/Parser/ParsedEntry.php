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

namespace Xmf\I18n\Parser;

/**
 * One translation entry parsed from a catalog or legacy define() file.
 *
 * @category  Xmf\I18n\Parser\ParsedEntry
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class ParsedEntry
{
    /**
     * @param string      $key   the constant/array key, e.g. _AM_MYMOD_SAVE
     * @param string      $value the (resolved) string value
     * @param string|null $note  translator note captured from a preceding comment
     * @param int         $line  1-based source line (0 = unknown)
     */
    public function __construct(
        public string $key,
        public string $value,
        public ?string $note = null,
        public int $line = 0,
    ) {
    }
}
