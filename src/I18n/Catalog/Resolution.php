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
 * The outcome of a catalog lookup: the value, which tier/locale satisfied
 * it (resolution-source tracking), or Missing. Returned by
 * {@see CatalogResolver} and surfaced in debug/health views.
 *
 * @category  Xmf\I18n\Catalog\Resolution
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class Resolution
{
    /**
     * @param string|array<string,string>|null $value plain string, plural map, or null on miss
     * @param list<ResolutionStep>             $trace every (tier, locale) examined, in order,
     *                                                up to and including the layer that hit
     */
    public function __construct(
        public string $key,
        public string|array|null $value,
        public ResolutionSource $source,
        public string $locale = '',
        public array $trace = [],
    ) {
    }

    public function found(): bool
    {
        return $this->source->found();
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'key'    => $this->key,
            'value'  => $this->value,
            'source' => $this->source->value,
            'locale' => $this->locale,
            'trace'  => array_map(static fn (ResolutionStep $s): array => $s->toArray(), $this->trace),
        ];
    }
}
