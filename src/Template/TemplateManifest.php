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

namespace Xmf\Template;

/**
 * Template manifest — a generated map so
 * the `db:` resource handler can answer "is this template admin-customized?"
 * without a MySQL round-trip per template.
 *
 * Pure, testable data structure + (de)serialization to a PHP source file
 * (same shape as the Discovery cache). No DB access happens in this class —
 * the manifest is built once from a scan result and cached to disk.
 *
 * @tier extended
 */
final class TemplateManifest
{
    /**
     * @param array<string, array{source: 'file'|'db', path: string}> $entries name => {source, path|id}
     */
    public function __construct(
        private array $entries = [],
    ) {
    }

    public function isCustomized(string $name): bool
    {
        return isset($this->entries[$name]) && 'db' === $this->entries[$name]['source'];
    }

    public function sourceOf(string $name): ?string
    {
        return $this->entries[$name]['source'] ?? null;
    }

    public function pathFor(string $name): ?string
    {
        return $this->entries[$name]['path'] ?? null;
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->entries);
    }

    /**
     * Build from a scan result: file templates + db-customized overrides
     * (db wins for a name present in both).
     *
     * @param array<string, string> $fileTemplates name => filepath
     * @param array<string, string> $dbCustomized  name => dbId
     */
    public static function build(array $fileTemplates, array $dbCustomized): self
    {
        $entries = [];

        foreach ($fileTemplates as $name => $path) {
            $entries[$name] = ['source' => 'file', 'path' => $path];
        }

        foreach ($dbCustomized as $name => $dbId) {
            $entries[$name] = ['source' => 'db', 'path' => $dbId];
        }

        return new self($entries);
    }

    /** Serialize to a PHP array file (like the Discovery cache). */
    public function toPhpSource(): string
    {
        return '<?php return ' . var_export($this->entries, true) . ";\n";
    }

    /** @param array<string, array{source: string, path: string}> $entries */
    public static function fromArray(array $entries): self
    {
        return new self($entries);
    }
}
