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

namespace Xmf\ValueObject;

use Xmf\Enum\RatingStyle;

/**
 * Immutable representation of a single rating vote.
 *
 * @tier core
 */
final readonly class RatingEntry implements \Stringable, \JsonSerializable
{
    public function __construct(
        public string $module,
        public string $entityType,
        public int $entityId,
        public int $uid,
        public string $value,
        public RatingStyle $style,
    ) {
    }

    public function __toString(): string
    {
        return $this->value;
    }

    /** @return array{module: string, entityType: string, entityId: int, uid: int, value: string, style: string} */
    public function jsonSerialize(): array
    {
        return [
            'module'     => $this->module,
            'entityType' => $this->entityType,
            'entityId'   => $this->entityId,
            'uid'        => $this->uid,
            'value'      => $this->value,
            'style'      => $this->style->value,
        ];
    }
}
