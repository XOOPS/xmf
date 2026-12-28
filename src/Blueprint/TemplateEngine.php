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

namespace Xmf\Blueprint;

/**
 * Simple string-replacement template engine for code generation.
 *
 * NOT Smarty — this is purely for scaffolding PHP/SQL/TPL source files.
 * Uses {{variable}} placeholders that are replaced with provided values.
 *
 * Usage:
 *   $engine = new TemplateEngine();
 *   $output = $engine->render(
 *       'class {{className}} extends \XoopsObject { }',
 *       ['className' => 'Post'],
 *   );
 *   // Returns: 'class Post extends \XoopsObject { }'
 *
 * Block support:
 *   {{#fields}}
 *   $this->initVar('{{name}}', {{type}}, {{default}});
 *   {{/fields}}
 *
 * @tier 1 (core — pure string manipulation, zero deps)
 */
final class TemplateEngine
{
    /**
     * Render a template with variable replacements.
     *
     * @param string $template Template string with {{variable}} placeholders
     * @param array<string, string|int|bool|list<array<string, string>>> $variables Key-value pairs
     * @return string Rendered output
     */
    public function render(string $template, array $variables): string
    {
        // First, process block sections: {{#key}}...{{/key}}
        $output = $this->processBlocks($template, $variables);

        // Then, replace simple {{variable}} placeholders
        foreach ($variables as $key => $value) {
            if (is_string($value) || is_int($value)) {
                $output = str_replace('{{' . $key . '}}', (string) $value, $output);
            } elseif (is_bool($value)) {
                $output = str_replace('{{' . $key . '}}', $value ? 'true' : 'false', $output);
            }
        }

        return $output;
    }

    /**
     * Render a template from a file path.
     *
     * @param string $filePath Path to template file
     * @param array<string, string|int|bool|list<array<string, string>>> $variables
     * @return string Rendered output
     *
     * @throws \RuntimeException if file cannot be read
     */
    public function renderFile(string $filePath, array $variables): string
    {
        $content = @file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException("Cannot read template file: {$filePath}");
        }

        return $this->render($content, $variables);
    }

    /**
     * Process block sections: {{#key}}content{{/key}}.
     *
     * When the variable is a list of arrays, the block is repeated
     * for each item with the item's keys available as {{key}}.
     *
     * @param string $template
     * @param array<string, mixed> $variables
     * @return string
     */
    private function processBlocks(string $template, array $variables): string
    {
        // Match {{#blockName}}...{{/blockName}} (non-greedy, multiline)
        return (string) preg_replace_callback(
            '/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s',
            function (array $matches) use ($variables): string {
                $blockName = $matches[1];
                $blockTemplate = $matches[2];

                if (!isset($variables[$blockName])) {
                    return '';
                }

                $items = $variables[$blockName];
                if (!is_array($items)) {
                    return '';
                }

                $output = '';
                foreach ($items as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $line = $blockTemplate;
                    foreach ($item as $key => $value) {
                        $strValue = is_string($value) ? $value : (is_scalar($value) ? (string) $value : '');
                        $line = str_replace('{{' . $key . '}}', $strValue, $line);
                    }
                    $output .= $line;
                }

                return $output;
            },
            $template,
        );
    }
}
