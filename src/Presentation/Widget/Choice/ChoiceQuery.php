<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
*/

namespace Xmf\Presentation\Widget\Choice;

/**
 * Who asks for choices, and for which ones.
 *
 * @tier extended
 */
final readonly class ChoiceQuery
{
    public const int MAXIMUM = 100;

    public int $limit;

    /**
     * @param list<int>            $groups groups of the person who edits
     * @param array<string, mixed> $props  other fields of the widget, for choices that depend on them
     */
    public function __construct(
        public array $groups,
        public string $language,
        public string $search = '',
        int $limit = 50,
        public array $props = [],
    ) {
        $this->limit = max(1, min(self::MAXIMUM, $limit));
    }
}
