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

namespace Xmf\Validation\Attribute;

use Xmf\Validation\RuleInterface;

/**
 * Validation attribute — declares rules for entity properties.
 *
 * Applied to PHP 8.4 property-hook properties alongside #[Field].
 * Rules are discovered by AttributeValidator via reflection.
 *
 * Usage:
 *   #[Validate(new Required(), new MinLength(3), new MaxLength(255))]
 *   public string $title { ... }
 *
 * The attribute accepts variadic RuleInterface instances. Each rule
 * is evaluated in order; all violations are collected (non-fail-fast).
 *
 * @tier 1 (core — zero deps beyond RuleInterface)
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class Validate
{
    /** @var list<RuleInterface> */
    public array $rules;

    public function __construct(RuleInterface ...$rules)
    {
        $this->rules = array_values($rules);
    }
}
