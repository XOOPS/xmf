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
 * Naming rules for XOOPS module artifacts.
 *
 * Converts between module dirname and the naming patterns used
 * for tables, classes, handlers, templates, and language constants.
 *
 * Usage:
 *   $conv = new NamingConvention('xmfblog');
 *   $conv->tableName('posts');     // 'xmfblog_posts'
 *   $conv->entityClass('Post');    // 'XmfBlog\Post'
 *   $conv->handlerClass('Post');   // 'XmfBlog\PostHandler'
 *   $conv->templateName('index');  // 'xmfblog_index.tpl'
 *   $conv->langConstant('NAME');   // '_MI_XMFBLOG_NAME'
 */
final readonly class NamingConvention
{
    public string $dirname;
    public string $namespace;
    public string $upperDirname;

    public function __construct(string $dirname)
    {
        $this->dirname = strtolower($dirname);
        $this->namespace = ucfirst($this->dirname);
        $this->upperDirname = strtoupper($this->dirname);
    }

    /**
     * Database table name for an entity.
     *
     * @param string $suffix Table suffix (e.g., 'posts', 'categories')
     */
    public function tableName(string $suffix): string
    {
        return $this->dirname . '_' . $suffix;
    }

    /**
     * Short class name for an entity.
     *
     * Studly-cases, so a multi-word entity name reaches PHP as a readable class:
     * 'media_asset' becomes MediaAsset rather than the Mediaasset a plain
     * ucfirst() produces. Single-word names are unchanged by this.
     *
     * @param string $entityName Entity name as declared (e.g. 'post', 'media_asset')
     */
    public function className(string $entityName): string
    {
        $parts = preg_split('/[^A-Za-z0-9]+/', $entityName, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($parts) || [] === $parts) {
            return ucfirst($entityName);
        }

        $className = '';
        foreach ($parts as $part) {
            $className .= ucfirst(strtolower($part));
        }

        return $className;
    }

    /**
     * Fully qualified entity class name.
     *
     * @param string $name Short class name (e.g., 'Post', 'Category')
     */
    public function entityClass(string $name): string
    {
        return $this->namespace . '\\' . $name;
    }

    /**
     * Fully qualified handler class name.
     *
     * @param string $entityName Short entity name (e.g., 'Post')
     */
    public function handlerClass(string $entityName): string
    {
        return $this->namespace . '\\' . $entityName . 'Handler';
    }

    /**
     * Template filename.
     *
     * @param string $page Page name (e.g., 'index', 'view', 'category')
     * @param string $prefix Optional prefix for admin templates (e.g., 'admin')
     */
    public function templateName(string $page, string $prefix = ''): string
    {
        $parts = [$this->dirname];
        if ($prefix !== '') {
            $parts[] = $prefix;
        }
        $parts[] = $page;

        return implode('_', $parts) . '.tpl';
    }

    /**
     * Language constant name.
     *
     * @param string $key Constant key (e.g., 'NAME', 'DESC', 'ADMIN_POSTS')
     * @param string $scope Scope prefix: 'MI' (modinfo), 'AM' (admin), 'MB' (main/blocks), 'CO' (common)
     */
    public function langConstant(string $key, string $scope = 'MI'): string
    {
        return '_' . strtoupper($scope) . '_' . $this->upperDirname . '_' . strtoupper($key);
    }

    /**
     * Admin menu link path.
     *
     * @param string $page Page filename (e.g., 'index.php', 'post.php')
     */
    public function adminLink(string $page): string
    {
        return 'admin/' . $page;
    }

    /**
     * Block function name prefix.
     *
     * @param string $blockName Block identifier (e.g., 'recent', 'categories')
     */
    public function blockFunction(string $blockName): string
    {
        return $this->dirname . '_block_' . $blockName;
    }

    /**
     * Permission name for a specific capability.
     *
     * @param string $capability Capability name (e.g., 'read', 'submit', 'admin')
     */
    public function permissionName(string $capability): string
    {
        return $this->dirname . '_' . $capability;
    }
}
