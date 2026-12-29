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

namespace Xmf\Presentation\Widget;

use Xmf\Presentation\Widget\Choice\Choice;

/** @tier extended */
final readonly class PropDefinition
{
    /**
     * @param array<int|string, string> $options stored value => text of a select field.
     *                                           In a list like ['list', 'grid'], the texts are the values.
     * @param string|null               $choices a ChoiceProviderInterface, for choices that are not known here
     */
    public function __construct(
        public string $name,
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

    /**
     * The fixed options, as value and text.
     *
     * @return list<Choice>
     */
    public function optionChoices(): array
    {
        $choices = [];
        foreach ($this->options as $value => $label) {
            $choices[] = new Choice(array_is_list($this->options) ? $label : (string) $value, $label);
        }

        return $choices;
    }

    /**
     * Forms of XMF 2.0.0 Alpha 1 have stored the text of an option, "Primary" and not "primary".
     *
     * @param string $stored a stored value
     * @return string the value of the option with this text, or $stored
     */
    public function optionValue(string $stored): string
    {
        $values = array_column($this->optionChoices(), 'value', 'label');

        return in_array($stored, $values, true) ? $stored : ($values[$stored] ?? $stored);
    }
}
