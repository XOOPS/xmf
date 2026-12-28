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

/**
 * Resolves widget templates with cascading precedence:
 *
 *  1. Theme override:    {themePath}/{template}
 *  2. Module template:   {modulePath}/{template}
 *  3. Framework default: {frameworkPath}/{template}
 *  4. Definition value:  the template name as-is (for Smarty db: resources etc.)
 *
 * Cascade paths are injectable for testability. In production, they are
 * configured at boot time with XOOPS path constants.
 *
 * @tier extended
 */
final class TemplateResolver
{
    /**
     * @param string|null $themePath     Base path for theme overrides (e.g., themes/starter/widgets/)
     * @param string|null $modulePath    Base path for module templates (e.g., modules/xmfblog/templates/widgets/)
     * @param string|null $frameworkPath Base path for framework defaults (e.g., xmf/templates/widgets/)
     */
    public function __construct(
        private readonly ?string $themePath = null,
        private readonly ?string $modulePath = null,
        private readonly ?string $frameworkPath = null,
    ) {
    }

    /**
     * Resolve template for a widget, optionally with a variant.
     *
     * Returns the resolved template path, or null if no template defined.
     */
    public function resolve(WidgetDefinition $def, ?string $variant = null): ?string
    {
        // Get the template name: variant template takes precedence
        $templateName = null;
        if ($variant !== null) {
            $variantDef = $def->variant($variant);
            if ($variantDef !== null) {
                $templateName = $variantDef->template;
            }
        }
        if ($templateName === null) {
            $templateName = $def->template;
        }

        // No template defined at all
        if ($templateName === null) {
            return null;
        }

        // If cascade paths are configured, check filesystem in order
        return $this->cascadeResolve($templateName) ?? $templateName;
    }

    /**
     * Check cascade paths for the template file.
     * Returns the first path that exists, or null if none found.
     */
    private function cascadeResolve(string $templateName): ?string
    {
        $candidates = [];

        if ($this->themePath !== null) {
            $candidates[] = rtrim($this->themePath, '/\\') . '/' . $templateName;
        }
        if ($this->modulePath !== null) {
            $candidates[] = rtrim($this->modulePath, '/\\') . '/' . $templateName;
        }
        if ($this->frameworkPath !== null) {
            $candidates[] = rtrim($this->frameworkPath, '/\\') . '/' . $templateName;
        }

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        // No cascade paths configured or no file found — return null
        // (caller falls back to template name as-is)
        return null;
    }
}
