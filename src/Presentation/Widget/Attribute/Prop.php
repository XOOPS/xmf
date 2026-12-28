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

namespace Xmf\Presentation\Widget\Attribute;

/** @tier extended */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class Prop
{
    /**
     * @param array<int|string, string> $options stored value => text of a select field.
     *                                           In a list like ['list', 'grid'], the texts are the values.
     * @param class-string|null         $choices a ChoiceProviderInterface, for choices that are not known here
     */
    public function __construct(
        public string $type = 'string',
        public mixed $default = null,
        public string $label = '',
        public string $description = '',
        public ?int $min = null,
        public ?int $max = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public array $options = [],
        public ?string $choices = null,
    ) {
    }
}
