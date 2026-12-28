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

namespace Xmf\Enum;

/**
 * Defines available rating display styles.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
enum RatingStyle: string
{
    case ThumbsUpDown = 'thumbs';
    case Reactions    = 'reactions';
    case Stars5       = 'stars';
    case Numeric5     = 'numeric5';
    case Numeric10    = 'numeric10';

    public function label(): string
    {
        return match ($this) {
            self::ThumbsUpDown => 'Thumbs Up/Down',
            self::Reactions    => 'Reactions',
            self::Stars5       => 'Stars (1-5)',
            self::Numeric5     => '1-5 Numeric',
            self::Numeric10    => '1-10 Numeric',
        };
    }

    /**
     * Single-vote styles allow only one vote per user per entity.
     * Reactions allow multiple (like + love on same entity).
     */
    public function isSingleVote(): bool
    {
        return $this !== self::Reactions;
    }

    public function maxValue(): int
    {
        return match ($this) {
            self::ThumbsUpDown => 1,
            self::Reactions    => 1,
            self::Stars5       => 5,
            self::Numeric5     => 5,
            self::Numeric10    => 10,
        };
    }
}
