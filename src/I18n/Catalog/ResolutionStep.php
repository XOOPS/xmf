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

namespace Xmf\I18n\Catalog;

/**
 * One examined (tier, locale) pair in a resolution trace: which catalog
 * layer was consulted, at which locale, and whether the key was present
 * there.
 *
 * @category  Xmf\I18n\Catalog\ResolutionStep
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class ResolutionStep
{
    /**
     * @param string $domain the tier's catalog domain (e.g. "main"), '' if untagged
     * @param string $path   the file-backed catalog consulted, '' when not applicable
     */
    public function __construct(
        public ResolutionSource $source,
        public string $locale,
        public bool $hit,
        public string $domain = '',
        public string $path = '',
    ) {
    }

    /** @return array{source:string,locale:string,hit:bool,domain:string,path:string} */
    public function toArray(): array
    {
        return [
            'source' => $this->source->value,
            'locale' => $this->locale,
            'hit'    => $this->hit,
            'domain' => $this->domain,
            'path'   => $this->path,
        ];
    }
}
