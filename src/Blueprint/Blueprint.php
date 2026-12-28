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

use Xmf\Convention\ConventionRegistry;
use Xmf\Convention\DiscoveryConvention;
use Xmf\Convention\NamingConvention;

/**
 * Orchestrates code generation from a BlueprintDefinition.
 *
 * Combines EntityGenerator and AdminGenerator with ConventionRegistry
 * to produce a complete set of module scaffolding files.
 *
 * Usage:
 *   $bp = new Blueprint(new ConventionRegistry('/path/to/modules'));
 *   $files = $bp->generate($definition);
 *   // Returns: ['path/to/Post.php' => '<?php ...', ...]
 *
 *   $bp->generateToFilesystem($definition);
 *   // Writes all files to disk
 *
 * @tier 2 (extended — uses ConventionRegistry)
 */
final class Blueprint
{
    private readonly TemplateEngine $engine;

    private readonly EntityGenerator $entityGenerator;

    private readonly AdminGenerator $adminGenerator;

    public function __construct(
        private readonly ConventionRegistry $conventions,
    ) {
        $this->engine = new TemplateEngine();
        $this->entityGenerator = new EntityGenerator($this->engine);
        $this->adminGenerator = new AdminGenerator($this->engine);
    }

    /**
     * Generate all files for a module blueprint.
     *
     * Returns an associative array of file paths (relative to modules/) => content.
     * Does NOT write to disk — caller decides what to do with them.
     *
     * @return array<string, string> relative path => file content
     */
    public function generate(BlueprintDefinition $definition): array
    {
        $dirname = $definition->moduleDirname;
        $this->conventions->register($dirname);
        $naming = $this->conventions->naming($dirname);
        $discovery = $this->conventions->discovery($dirname);

        $files = [];

        // Generate autoloader
        $files[$dirname . '/autoload.php'] = $this->generateAutoloader($definition, $naming);

        // Per-entity files
        foreach ($definition->getEntityNames() as $entityName) {
            // Entity class
            $entityPath = 'src/' . $naming->className($entityName) . '.php';
            $files[$dirname . '/' . $entityPath] = $this->entityGenerator->generateEntity(
                $definition,
                $entityName,
                $naming,
            );

            // Persistence class — a repository for attribute entities, a handler for XoopsObject ones
            if (EntityStyle::Attribute === $definition->getEntityStyle($entityName)) {
                $repositoryPath = 'src/' . $naming->className($entityName) . 'Repository.php';
                $files[$dirname . '/' . $repositoryPath] = $this->entityGenerator->generateRepository(
                    $definition,
                    $entityName,
                    $naming,
                );
            } else {
                $handlerPath = 'src/' . $naming->className($entityName) . 'Handler.php';
                $files[$dirname . '/' . $handlerPath] = $this->entityGenerator->generateHandler(
                    $definition,
                    $entityName,
                    $naming,
                );
            }

            // Admin CRUD page
            $adminPath = 'admin/' . strtolower($entityName) . '.php';
            $files[$dirname . '/' . $adminPath] = $this->adminGenerator->generateAdminPage(
                $definition,
                $entityName,
                $naming,
            );

            // Admin list template
            $tplName = $dirname . '_admin_' . strtolower($entityName) . 's.tpl';
            $files[$dirname . '/templates/admin/' . $tplName] = $this->adminGenerator->generateListTemplate(
                $definition,
                $entityName,
                $naming,
            );
        }

        // SQL schema (all entities combined)
        $files[$dirname . '/sql/mysql.sql'] = $this->generateCombinedSql($definition, $naming);

        // Language constants
        $files[$dirname . '/language/english/admin.php'] = $this->generateCombinedLanguage($definition);

        return $files;
    }

    /**
     * Generate files and write them to the filesystem.
     *
     * @param string $basePath Base path for modules directory
     * @return list<string> List of written file paths
     *
     * @throws \RuntimeException if directory creation or file write fails
     */
    public function generateToFilesystem(BlueprintDefinition $definition, string $basePath): array
    {
        $files = $this->generate($definition);
        $written = [];

        foreach ($files as $relativePath => $content) {
            $fullPath = rtrim($basePath, '/') . '/' . $relativePath;
            $dir = dirname($fullPath);

            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new \RuntimeException("Cannot create directory: {$dir}");
            }

            if (file_put_contents($fullPath, $content) === false) {
                throw new \RuntimeException("Cannot write file: {$fullPath}");
            }

            $written[] = $fullPath;
        }

        return $written;
    }

    /**
     * Generate the PSR-4 autoloader for the module.
     */
    private function generateAutoloader(BlueprintDefinition $definition, NamingConvention $naming): string
    {
        $namespace = $naming->namespace;

        return $this->engine->render(
            <<<'TPL'
<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = '{{namespace}}\\';
    $baseDir = __DIR__ . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});
TPL,
            ['namespace' => $namespace],
        );
    }

    /**
     * Combine SQL for all entities.
     */
    private function generateCombinedSql(BlueprintDefinition $definition, NamingConvention $naming): string
    {
        $sql = '';
        foreach ($definition->getEntityNames() as $entityName) {
            $sql .= $this->entityGenerator->generateSql($definition, $entityName, $naming);
            $sql .= "\n";
        }

        return $sql;
    }

    /**
     * Combine language constants for all entities.
     */
    private function generateCombinedLanguage(BlueprintDefinition $definition): string
    {
        $lines = "<?php\n\ndeclare(strict_types=1);\n\n";

        foreach ($definition->getEntityNames() as $entityName) {
            $lines .= $this->adminGenerator->generateLanguageConstants($definition, $entityName);
            $lines .= "\n";
        }

        return $lines;
    }
}
