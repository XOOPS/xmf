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

use Xmf\Blueprint\Schema\ModuleSchema;
use Xmf\Convention\ConventionRegistry;
use Xmf\Request;

/**
 * AutoAdminController — zero-code admin CRUD for any ModuleSchema entity.
 *
 * The Naked Objects philosophy: declare what the domain looks like; the UI
 * generates itself. A module author defines a ModuleSchema, drops one
 * require into each admin page, and gets full list/edit/save/delete CRUD
 * with no hand-written PHP.
 *
 * ## Usage in admin/post.php
 *
 * ```php
 * require_once dirname(__DIR__) . '/autoload.php';
 *
 * use Xmf\Blueprint\AutoAdminController;
 * use Xmf\Blueprint\Schema\ModuleSchema;
 * use Xmf\Blueprint\Schema\FieldDefinition;
 * use Xmf\Blueprint\Schema\RelationDefinition;
 *
 * $schema = ModuleSchema::for('xmfblog', 'XMF Blog')
 *     ->entity('post')
 *         ->field(FieldDefinition::string('title')->required()->maxLength(255))
 *         ->field(FieldDefinition::text('body')->required())
 *         ->field(FieldDefinition::enum('status', PostStatus::class)->default('draft'))
 *         ->relation(RelationDefinition::hasMany('comment', 'post_id'))
 *     ->end();
 *
 * AutoAdminController::boot()->handle($schema, entityName: 'post');
 * ```
 *
 * ## What it does
 *
 * 1. Calls `$schema->toDefinition()` → `BlueprintDefinition`
 * 2. Reads `?op=` from the request (list | edit | save | delete)
 * 3. For `list`: queries via XoopsObjectHandler, builds DataTable, assigns to Smarty
 * 4. For `edit`: builds form via AdminGenerator, assigns to Smarty
 * 5. For `save`: reads POST via Request helpers, persists, redirects
 * 6. For `delete`: confirms + deletes, redirects
 *
 * All Smarty rendering is delegated to the existing module templates when present;
 * falls back to inline HTML via AdminGenerator when templates are absent.
 *
 * @tier 2 (extended — uses ConventionRegistry, AdminGenerator, Request)
 */
final class AutoAdminController
{
    private readonly AdminGenerator $adminGenerator;
    private readonly ConventionRegistry $conventions;
    private readonly AutoAdminFormFactory $formFactory;

    public function __construct(
        ?AdminGenerator $adminGenerator = null,
        ?ConventionRegistry $conventions = null,
        ?AutoAdminFormFactory $formFactory = null,
    ) {
        $engine = new TemplateEngine();
        $this->adminGenerator = $adminGenerator ?? new AdminGenerator($engine);
        $this->conventions    = $conventions    ?? new ConventionRegistry(XOOPS_ROOT_PATH . '/modules');
        $this->formFactory    = $formFactory    ?? new AutoAdminFormFactory();
    }

    /**
     * Convenience factory — matches the module's root path automatically.
     */
    public static function boot(): self
    {
        return new self();
    }

    /**
     * Handle the current HTTP request for the given entity.
     *
     * Reads `?op=` (list|edit|save|delete) and drives the full CRUD cycle.
     * Exits via `redirect_header()` after write operations; echoes content for reads.
     *
     * @param ModuleSchema $schema The module's schema declaration
     * @param string       $entityName The entity name to manage (e.g. 'post')
     */
    public function handle(ModuleSchema $schema, string $entityName): void
    {
        $definition  = $schema->toDefinition();
        $dirname     = $schema->getModuleDirname();
        $this->conventions->register($dirname);
        $naming      = $this->conventions->naming($dirname);
        $moduleUpper = strtoupper($dirname);
        $entityLower = strtolower($entityName);
        $entityUpper = strtoupper($entityName);

        $op      = Request::getString('op', 'list');
        $fields  = $definition->getFields($entityName);
        $pkField = $fields[0]['name'] ?? "{$entityLower}_id";

        // Load the XoopsObject handler for this entity (convention-based)
        $db      = \XoopsDatabaseFactory::getDatabaseConnection();
        $handlerClass = $naming->namespace . '\\' . $naming->className($entityName) . 'Handler';
        /** @var \XoopsPersistableObjectHandler $handler */
        $handler = class_exists($handlerClass)
            ? new $handlerClass($db)
            : \xoops_getHandler($entityLower, $dirname);

        match ($op) {
            'edit'   => $this->handleEdit($handler, $definition, $entityName, $pkField),
            'save'   => $this->handleSave($handler, $fields, $pkField, $entityLower, $moduleUpper, $entityUpper, $dirname),
            'delete' => $this->handleDelete($handler, $pkField, $entityLower, $moduleUpper, $entityUpper),
            default  => $this->handleList($handler, $definition, $entityName, $naming, $pkField, $entityLower),
        };
    }

    // =========================================================================
    // Private operation handlers
    // =========================================================================

    private function handleList(
        \XoopsPersistableObjectHandler $handler,
        BlueprintDefinition $definition,
        string $entityName,
        \Xmf\Convention\NamingConvention $naming,
        string $pkField,
        string $entityLower,
    ): void {
        $objects = $handler->getObjects(criteria: null, id_as_key: false);
        $items   = [];
        foreach ($objects as $obj) {
            $row = [];
            foreach ($definition->getFields($entityName) as $field) {
                $name      = $field['name'] ?? '';
                $row[$name] = $obj->getVar($name);
            }
            $items[] = $row;
        }

        $GLOBALS['xoopsTpl']->assign('items',      $items);
        $GLOBALS['xoopsTpl']->assign('entityLower', $entityLower);
        $GLOBALS['xoopsTpl']->assign('pkField',     $pkField);

        // Render: prefer a module template, fall back to inline generated HTML
        $tplName = $definition->moduleDirname . '_admin_' . $entityLower . 's.tpl';
        if ($GLOBALS['xoopsModule'] !== null) {
            $GLOBALS['xoopsTpl']->display("db:{$tplName}");
        } else {
            echo $this->adminGenerator->generateListTemplate($definition, $entityName, $naming);
        }
    }

    private function handleEdit(
        \XoopsPersistableObjectHandler $handler,
        BlueprintDefinition $definition,
        string $entityName,
        string $pkField,
    ): void {
        $id     = Request::getInt($pkField, 0);
        $entity = ($id > 0) ? $handler->get($id) : $handler->create();

        if (!is_object($entity)
            || !method_exists($entity, 'getVar')
            || !method_exists($entity, 'getValues')
        ) {
            redirect_header(strtolower($entityName) . '.php', 3, 'Entity not found');
            return;
        }

        $GLOBALS['xoopsTpl']->assign('entity',     $entity ? $entity->getValues() : []);
        $GLOBALS['xoopsTpl']->assign('pkField',    $pkField);
        $GLOBALS['xoopsTpl']->assign('entityName', $entityName);

        if (!class_exists(\XoopsThemeForm::class)) {
            include_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';
        }
        echo $this->formFactory
            ->build($definition, $entityName, $entity, $pkField, $id)
            ->render();
    }

    private function handleSave(
        \XoopsPersistableObjectHandler $handler,
        array $fields,
        string $pkField,
        string $entityLower,
        string $moduleUpper,
        string $entityUpper,
        string $dirname,
    ): void {
        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header("{$entityLower}.php", 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            return;
        }

        $id     = Request::getInt($pkField, 0);
        $entity = ($id > 0) ? $handler->get($id) : $handler->create();

        if (!$entity) {
            redirect_header("{$entityLower}.php", 3, 'Entity not found');
            return;
        }

        foreach ($fields as $i => $field) {
            if ($i === 0) {
                continue; // Skip primary key
            }
            $name  = $field['name'] ?? '';
            $value = Request::getString($name, '');
            $entity->setVar($name, $value);
        }

        if ($handler->insert($entity)) {
            redirect_header("{$entityLower}.php", 2, constant("_AM_{$moduleUpper}_{$entityUpper}_SAVED") ?: 'Saved successfully.');
        } else {
            redirect_header("{$entityLower}.php?op=edit&{$pkField}={$id}", 3, $entity->getHtmlErrors());
        }
    }

    private function handleDelete(
        \XoopsPersistableObjectHandler $handler,
        string $pkField,
        string $entityLower,
        string $moduleUpper,
        string $entityUpper,
    ): void {
        $id = Request::getInt($pkField, 0);

        if (!$GLOBALS['xoopsSecurity']->check()) {
            redirect_header("{$entityLower}.php", 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            return;
        }

        $entity = $handler->get($id);
        if ($entity && $handler->delete($entity)) {
            redirect_header("{$entityLower}.php", 2, constant("_AM_{$moduleUpper}_{$entityUpper}_DELETED") ?: 'Deleted successfully.');
        } else {
            redirect_header("{$entityLower}.php", 3, 'Delete failed.');
        }
    }
}
