<?php

declare(strict_types=1);

// Stand-in for the class of the core, for both test bootstraps.
class XoopsFormCheckBox extends XoopsFormElement
{
    /** @var array<string|int, string> */
    public array $options = [];

    public function __construct(string $caption = '', string $name = '', public mixed $checked = null, string $delimeter = '&nbsp;')
    {
        parent::__construct($caption, $name);
    }

    public function addOption(string|int $value, string $name = ''): void
    {
        $this->options[$value] = $name;
    }
}
