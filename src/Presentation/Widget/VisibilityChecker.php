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

/** @tier extended */
final class VisibilityChecker
{
    /**
     * @param callable|null $groupResolver Returns current user's group IDs.
     *                                     Signature: () => list<int>
     *                                     Null = no group checking (all visible).
     */
    public function __construct(
        private readonly mixed $groupResolver = null,
    ) {}

    /**
     * Check if a widget is visible.
     *
     * Two checks:
     * 1. Widget's isVisible() method (instance-level, dynamic)
     * 2. Definition's visibilityGroups (attribute-level, static)
     *
     * Both must pass.
     */
    public function isVisible(WidgetInterface $widget, WidgetDefinition $definition): bool
    {
        // Check instance-level visibility first
        if (!$widget->isVisible()) {
            return false;
        }

        // If no visibility groups defined, visible to all
        if ($definition->visibilityGroups === []) {
            return true;
        }

        // If no group resolver available, can't check — default to visible
        if ($this->groupResolver === null) {
            return true;
        }

        // Get current user's groups
        $userGroups = ($this->groupResolver)();
        if (!is_array($userGroups)) {
            return true;
        }

        // Check if any user group matches any visibility group
        foreach ($definition->visibilityGroups as $requiredGroup) {
            if (in_array($requiredGroup, $userGroups, false)) {
                return true;
            }
        }

        return false;
    }
}
