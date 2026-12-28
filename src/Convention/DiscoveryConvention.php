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

namespace Xmf\Convention;

/**
 * Path and file discovery rules for XOOPS modules.
 *
 * Resolves standard file locations within a module directory
 * following XOOPS conventions. Used by code generators and
 * module discovery tools.
 *
 * Usage:
 *   $discovery = new DiscoveryConvention('/path/to/modules/xmfblog');
 *   $discovery->srcPath();              // '/path/to/modules/xmfblog/src'
 *   $discovery->entityPath('Post');     // '/path/to/modules/xmfblog/src/Post.php'
 *   $discovery->templatePath('index');  // '/path/to/modules/xmfblog/templates/xmfblog_index.tpl'
 */
final readonly class DiscoveryConvention
{
    private NamingConvention $naming;

    public function __construct(
        public string $modulePath,
        ?NamingConvention $naming = null,
    ) {
        $this->naming = $naming ?? new NamingConvention(basename($modulePath));
    }

    /**
     * PSR-4 source directory.
     */
    public function srcPath(): string
    {
        return $this->modulePath . '/src';
    }

    /**
     * Path to an entity class file.
     */
    public function entityPath(string $name): string
    {
        return $this->srcPath() . '/' . $name . '.php';
    }

    /**
     * Path to a handler class file.
     */
    public function handlerPath(string $entityName): string
    {
        return $this->srcPath() . '/' . $entityName . 'Handler.php';
    }

    /**
     * Templates directory.
     */
    public function templatesPath(): string
    {
        return $this->modulePath . '/templates';
    }

    /**
     * Path to a specific template file.
     */
    public function templatePath(string $page, string $prefix = ''): string
    {
        $dir = $prefix !== '' ? $this->templatesPath() . '/' . $prefix : $this->templatesPath();

        return $dir . '/' . $this->naming->templateName($page, $prefix);
    }

    /**
     * Admin directory.
     */
    public function adminPath(): string
    {
        return $this->modulePath . '/admin';
    }

    /**
     * Path to an admin page file.
     */
    public function adminPagePath(string $page): string
    {
        return $this->adminPath() . '/' . $page;
    }

    /**
     * SQL schema directory.
     */
    public function sqlPath(): string
    {
        return $this->modulePath . '/sql';
    }

    /**
     * Language directory for a given language.
     */
    public function languagePath(string $language = 'english'): string
    {
        return $this->modulePath . '/language/' . $language;
    }

    /**
     * Path to the module autoloader.
     */
    public function autoloaderPath(): string
    {
        return $this->modulePath . '/autoload.php';
    }

    /**
     * Path to the module manifest.
     */
    public function manifestPath(): string
    {
        return $this->modulePath . '/xoops_version.php';
    }

    /**
     * Path to the admin menu definition.
     */
    public function menuPath(): string
    {
        return $this->adminPath() . '/menu.php';
    }

    /**
     * Test data directory for a given language.
     */
    public function testdataPath(string $language = 'english'): string
    {
        return $this->modulePath . '/testdata/' . $language;
    }

    /**
     * Assets directory (CSS, JS, images).
     */
    public function assetsPath(): string
    {
        return $this->modulePath . '/assets';
    }

    /**
     * Get the naming convention instance.
     */
    public function naming(): NamingConvention
    {
        return $this->naming;
    }
}
