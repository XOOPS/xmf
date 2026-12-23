<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\I18n\Writer;

use Xmf\I18n\Parser\ParsedEntry;

/**
 * Emits a modern XOOPS 2.8 array-return catalog (`return ['KEY' => 'Value'];`)
 * with strict_types, translator notes as comments, and CLDR plural maps.
 *
 * Output is deterministic (stable key order) for clean git diffs.
 *
 * @category  Xmf\I18n\Writer\ArrayCatalogWriter
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class ArrayCatalogWriter
{
    public function __construct(
        private readonly bool $sortKeys = true,
    ) {
    }

    /**
     * @param array<string,string|array<string,string>> $entries key => value|pluralMap
     * @param array<string,string>                       $notes   key => translator note
     */
    public function render(array $entries, array $notes = [], string $headerComment = ''): string
    {
        if ($this->sortKeys) {
            uksort($entries, 'strnatcasecmp');
        }

        $out = "<?php\n\ndeclare(strict_types=1);\n\n";
        if ('' !== $headerComment) {
            $out .= "/*\n";
            // Text that ends the comment would run as PHP when the catalog is loaded.
            foreach (explode("\n", str_replace('*/', '* /', $headerComment)) as $line) {
                $out .= ' * ' . $line . "\n";
            }
            $out .= " */\n\n";
        }
        $out .= "return [\n";

        foreach ($entries as $key => $value) {
            if (isset($notes[$key]) && '' !== $notes[$key]) {
                // A closing tag ends PHP mode even in a line comment.
                $out .= '    // translators: ' . str_replace(["\r", "\n", '?>'], [' ', ' ', '? >'], $notes[$key]) . "\n";
            }
            $out .= '    ' . $this->exportString((string) $key) . ' => ' . $this->exportValue($value) . ",\n";
        }

        $out .= "];\n";

        return $out;
    }

    /**
     * Build a key=>value map (and a key=>note map) from parsed entries.
     *
     * @param list<ParsedEntry> $entries
     *
     * @return array{0:array<string,string>,1:array<string,string>}
     */
    public static function fromEntries(array $entries): array
    {
        $values = [];
        $notes  = [];
        foreach ($entries as $entry) {
            $values[$entry->key] = $entry->value;
            if (null !== $entry->note) {
                $notes[$entry->key] = $entry->note;
            }
        }

        return [$values, $notes];
    }

    /** @param string|array<string,string> $value */
    private function exportValue(string|array $value): string
    {
        if (is_string($value)) {
            return $this->exportString($value);
        }
        $parts = [];
        foreach ($value as $cat => $form) {
            $parts[] = $this->exportString((string) $cat) . ' => ' . $this->exportString($form);
        }

        return '[' . implode(', ', $parts) . ']';
    }

    private function exportString(string $s): string
    {
        return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $s) . "'";
    }
}
