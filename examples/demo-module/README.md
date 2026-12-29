# XMF Demo Module

A self-contained example demonstrating how the 52 new XMF architectural components
work together in a realistic XOOPS module scenario.

---

## Quick Start

### Prerequisites

- PHP 8.2+ (8.4+ recommended)
- Composer

### Run the Demo

```bash
# 1. Install dependencies
composer install --ignore-platform-reqs

# 2. Run the integration test
php vendor/bin/phpunit tests/unit/Examples/DemoModuleTest.php

# Expected output:
# OK (28 tests, 143 assertions)
```

That's it. No XOOPS installation, no database, no web server needed. The test stubs
in `tests/stubs/xoops_bootstrap.php` provide in-memory behavioral doubles for all
XOOPS core classes.

### Run with Verbose Output

```bash
php vendor/bin/phpunit tests/unit/Examples/DemoModuleTest.php --testdox
```

This shows each test name as a readable sentence, making it easy to see which
components are being exercised.

### Run a Single Test

```bash
# Test just the event system
php vendor/bin/phpunit tests/unit/Examples/DemoModuleTest.php --filter testEventSystem

# Test just the REST API
php vendor/bin/phpunit tests/unit/Examples/DemoModuleTest.php --filter testApiController
```

---

## What the Demo Covers

The demo implements a simple "Articles with Categories" module. Here is every XMF
component it exercises and where to find it:

### Source Files (examples/demo-module/src/)

| File | Components |
|------|------------|
| `Article.php` | 7 Object traits: ChangeTracking, XmfObject, Accessors, AuditTrail, SeoFields, JsonFields, MultiLingual. Plus CommonFieldsTrait, ObjectStatus enum, RowStatus enum. |
| `Category.php` | TreeTrait (parent/child hierarchy), ChangeTrackingTrait |
| `ArticleHandler.php` | HandlerTrait (beforeSave lifecycle hook), TemporalQueryTrait (publish window) |
| `CategoryHandler.php` | HandlerTrait, TreeHandlerTrait (getWithChildren, getDescendantIds) |
| `ArticleApiController.php` | ApiController (REST CRUD: index/show/store/update/destroy) |
| `ArticleEvent.php` | EventInterface (readonly domain event) |
| `CreateArticlesMigration.php` | Migration (createTable, addIndex) |
| `AuthMiddleware.php` | MiddlewareInterface (request filtering) |
| `DemoModule.php` | Container, ListenerProvider, EventBus, ConfigManager+ConfigSchema, CacheManager+CacheBackendInterface, Repository, Pipeline, ItemPermission, ServiceManager, PreloadEventBridge |

### Integration Test (tests/unit/Examples/DemoModuleTest.php)

| Test Method | What It Demonstrates |
|-------------|---------------------|
| `testContainerBootstrap` | DI Container: singleton, factory, get, has |
| `testArticleEntityTraits` | All 7 entity traits working together on one object |
| `testCategoryTreeTrait` | TreeTrait: parentId, isRoot, isLeaf |
| `testRepositoryCrud` | Repository: save, find, findAll, count, exists, delete |
| `testHandlerLifecycleHooks` | HandlerTrait: beforeSave, afterSave, beforeDelete, afterDelete |
| `testTemporalQueryTrait` | Publish-window criteria (date_publish/date_expire) |
| `testTreeHandlerTrait` | TreeHandlerTrait: getWithChildren, populateChildren, getDescendantIds |
| `testQueryBuilder` | QueryBuilder: for, select, where, whereIn, whereNested, orderBy, limit, fromCriteria, toSql, getBindings |
| `testTypedCriteriaItem` | TypedCriteriaItem: renderPrepared, getBindParams, IS NULL, IN |
| `testEventSystem` | EventBus + ListenerProvider with priorities, DotEvent |
| `testMiddlewarePipeline` | Pipeline + AuthMiddleware: block/pass requests |
| `testApiController` | ApiController CRUD + ApiResponse JSON serialization |
| `testConfigManager` | ConfigManager + ConfigSchema: defineSchema, load, dot-notation get |
| `testCacheManager` | CacheManager: set, get, remember, tag, invalidateTag |
| `testPermissions` | ItemPermission: savePermissions, accessGranted |
| `testMetaGenerator` | MetaGenerator: generateTitle, generateDescription, generateKeywords |
| `testSmartForm` | SmartForm: auto-generate form from field definitions |
| `testObjectTable` | ObjectTable: render HTML table from handler data |
| `testTableStateManager` | TableStateManager: pagination/sorting state, toCriteria |
| `testFieldDefinitionReader` | FieldDefinitionReader: introspect object field types |
| `testValueObjects` | Email (validation, domain), Money (add, subtract, formatted), Status (is, label) |
| `testMoneyValueObject` | Money: arithmetic, JSON serialization |
| `testStatusValueObject` | Status: wraps ObjectStatus enum |
| `testEnums` | DataType, ObjectStatus, RowStatus, ComparisonOperator |
| `testMigration` | Migration + MigrationRunner: migrate, rollback, version tracking |
| `testPreloadEventBridge` | Legacy bridge: camelCase preload methods to dot-notation events |
| `testServiceManager` | ServiceManager: registerProvider, getProvider, NullServiceProvider |
| `testJsonHelper` | XmfJsonHelper: encode, decode, isValid |

---

## How It Works

### Bootstrap Flow

`DemoModule::boot()` creates a fresh DI Container and registers all services:

```
Container::getInstance()
  ├── 'db'               → XoopsDatabase (test stub, in-memory)
  ├── 'events'           → ListenerProvider
  ├── 'event_bus'        → EventBus(ListenerProvider)
  ├── 'config'           → ConfigManager (with 4 ConfigSchemas)
  ├── 'cache'            → CacheManager (InMemoryCache backend)
  ├── 'article_handler'  → ArticleHandler(db)
  ├── 'category_handler' → CategoryHandler(db)
  ├── 'article_repo'     → Repository(article_handler, db)
  ├── 'permission'       → ItemPermission('demo', 'article_view')
  ├── 'service_manager'  → ServiceManager
  ├── 'pipeline'         → Pipeline(AuthMiddleware)
  ├── 'api_controller'   → ArticleApiController(article_repo, pipeline)
  └── 'preload_bridge'   → PreloadEventBridge(ListenerProvider)
```

Each test method gets a fresh container via `setUp()`, so tests are isolated.

### Key Design Patterns

**Entity with Traits** — Article.php composes 7 traits onto XoopsObject:
```php
$article->setVar('title', 'Hello');       // ChangeTrackingTrait marks dirty
$article->isDirty();                       // true
$article->getDiff();                       // ['title' => ['old' => '', 'new' => 'Hello']]
$article->setJsonField('tags_json', [...]);// JsonFieldsTrait encodes to JSON
$article->getLocalizedVar('title', 'fr');  // MultiLingualTrait reads title_fr
$article->markDefunct();                   // AuditTrailTrait soft-deletes
```

**Repository over Handler** — Repository wraps XoopsPersistableObjectHandler:
```php
$repo->save($article);                    // Calls handler->insert() or update()
$repo->findAll($queryBuilder);            // Converts QueryBuilder to CriteriaCompo
$repo->count();                           // handler->getCount()
```

**Event-Driven** — Dispatch domain events through the bus:
```php
$provider->addListener(ArticleEvent::class, fn($e) => log($e->action), 100);
$bus->dispatch(new ArticleEvent('created', 42));
```

**Middleware Pipeline** — Chain request processors:
```php
$pipeline->pipe(new AuthMiddleware());
$response = $pipeline->handle(HttpRequest::fromGlobals(), fn(HttpRequest $r) => HttpResponse::json([]));
```

---

## File Listing

```
examples/demo-module/
├── README.md                      ← You are here
└── src/
    ├── Article.php                ← Entity (7 traits)
    ├── ArticleApiController.php   ← REST controller
    ├── ArticleEvent.php           ← Domain event
    ├── ArticleHandler.php         ← Persistence handler
    ├── AuthMiddleware.php         ← HTTP middleware
    ├── Category.php               ← Entity (tree trait)
    ├── CategoryHandler.php        ← Tree handler
    ├── CreateArticlesMigration.php← Database migration
    └── DemoModule.php             ← Bootstrap + InMemoryCache

tests/unit/Examples/
    └── DemoModuleTest.php         ← Integration test (28 tests, 143 assertions)
```

---

## From Demo to Real XOOPS Module

This demo runs without XOOPS installed. To build a real installable XOOPS module,
see the section below.

### What a Real XOOPS Module Needs

A real XOOPS module lives in `htdocs/modules/mymodule/` and requires several
files that this demo omits because they depend on a running XOOPS installation:

```
modules/mymodule/
├── xoops_version.php       ← Module manifest (REQUIRED)
├── admin/
│   ├── index.php           ← Admin panel
│   └── menu.php            ← Admin navigation
├── class/                  ← Entities + handlers (or use src/ with PSR-4)
│   ├── Article.php
│   └── ArticleHandler.php
├── blocks/
│   └── latest.php          ← Sidebar block functions
├── templates/
│   ├── mymodule_index.html ← Smarty templates
│   └── blocks/
│       └── latest.html
├── language/
│   └── english/
│       ├── main.php        ← Frontend strings
│       ├── admin.php       ← Admin strings
│       └── modinfo.php     ← Module info strings
├── sql/
│   └── mysql.sql           ← Install schema
├── index.php               ← Frontend entry point
└── header.php / footer.php ← Common includes
```

#### 1. xoops_version.php (Module Manifest)

Every XOOPS module must have this file. It declares metadata, database tables,
admin capabilities, blocks, config options, and permissions:

```php
<?php
defined('XOOPS_ROOT_PATH') or die('XOOPS root path not defined');

$modversion['name']        = 'My Articles';
$modversion['version']     = '1.0.0';
$modversion['description'] = 'Article management with XMF components';
$modversion['author']      = 'Your Name';
$modversion['license']     = 'GPL-2.0-or-later';
$modversion['dirname']     = basename(__DIR__);
$modversion['image']       = 'assets/images/logo.png';

$modversion['hasAdmin']    = 1;   // Has admin panel
$modversion['hasMain']     = 1;   // Has frontend pages
$modversion['hasSearch']   = 0;

// Database tables
$modversion['sqlfile']['mysql'] = 'sql/mysql.sql';
$modversion['tables'][] = 'mymodule_articles';
$modversion['tables'][] = 'mymodule_categories';

// Admin menu
$modversion['adminindex'] = 'admin/index.php';
$modversion['adminmenu']  = 'admin/menu.php';

// Config (module preferences shown in XOOPS admin)
$modversion['config'][] = [
    'name'        => 'articles_per_page',
    'title'       => '_MI_MYMOD_PERPAGE',
    'description' => '_MI_MYMOD_PERPAGE_DESC',
    'formtype'    => 'textbox',
    'valuetype'   => 'int',
    'default'     => 10,
];

// Blocks (sidebar widgets)
$modversion['blocks'][] = [
    'file'        => 'blocks/latest.php',
    'name'        => 'Latest Articles',
    'description' => 'Shows recent articles',
    'show_func'   => 'mymodule_block_latest_show',
    'edit_func'   => 'mymodule_block_latest_edit',
    'options'     => '5|date_created',
    'template'    => 'mymodule_block_latest.html',
];

// Templates
$modversion['templates'][] = [
    'file'        => 'mymodule_index.html',
    'description' => 'Main index page',
];
```

#### 2. Frontend Entry Point (index.php)

```php
<?php
require_once dirname(__DIR__, 2) . '/mainfile.php';
require_once XOOPS_ROOT_PATH . '/header.php';

use Xmf\Module\Helper;
use Xmf\Request;

$helper = Helper::getHelper(basename(__DIR__));
$helper->loadLanguage('main');

// Use XMF components
$container = \XmfDemo\DemoModule::boot();
$repo = $container->get('article_repo');

$page = Request::getInt('page', 1);
$perPage = $helper->getConfig('articles_per_page');

$articles = $repo->findAll(
    \Xmf\Query\QueryBuilder::for('mymodule_articles')
        ->where('status', \Xmf\Enum\ComparisonOperator::Equal, 1)
        ->orderBy('date_created', 'DESC')
        ->limit($perPage, ($page - 1) * $perPage)
);

// Assign to Smarty template
$GLOBALS['xoopsTpl']->assign('articles', $articles);

require_once XOOPS_ROOT_PATH . '/footer.php';
```

#### 3. Admin Panel (admin/index.php)

```php
<?php
require_once dirname(__DIR__, 3) . '/mainfile.php';
require_once XOOPS_ROOT_PATH . '/include/cp_header.php';

use Xmf\Module\Admin;
use Xmf\Module\Helper;
use Xmf\Request;

$helper = Helper::getHelper(basename(dirname(__DIR__)));
$adminObject = Admin::getInstance();

$op = Request::getString('op', 'list');

switch ($op) {
    case 'list':
        $adminObject->addItemButton('Add Article', '?op=edit', 'add');
        echo $adminObject->renderButton('right');

        $handler = $helper->getHandler('article');
        $table = new \Xmf\Presentation\ObjectTable(
            $handler,
            ['article_id', 'title', 'status', 'date_created']
        );
        echo $table->render();
        break;

    case 'edit':
        $id = Request::getInt('id', 0);
        $handler = $helper->getHandler('article');
        $article = $id > 0 ? $handler->get($id) : $handler->create();

        $form = new \Xmf\Presentation\SmartForm($article, '?op=save');
        $form->addFieldsFromDefinition([
            'title'   => ['type' => 'text',     'caption' => 'Title',    'required' => true],
            'body'    => ['type' => 'textarea',  'caption' => 'Content'],
            'status'  => ['type' => 'select',    'caption' => 'Status'],
        ]);
        echo $form->render();
        break;

    case 'save':
        $handler = $helper->getHandler('article');
        $id = Request::getInt('article_id', 0);
        $article = $id > 0 ? $handler->get($id) : $handler->create();
        $article->setVar('title', Request::getString('title', ''));
        $article->setVar('body', Request::getText('body', ''));
        $handler->insert($article);
        redirect_header('?op=list', 2, 'Saved!');
        break;
}

require_once XOOPS_ROOT_PATH . '/include/cp_footer.php';
```

#### 4. SQL Schema (sql/mysql.sql)

```sql
CREATE TABLE `mymodule_articles` (
    `article_id`       int(11)      NOT NULL AUTO_INCREMENT,
    `category_id`      int(11)      NOT NULL DEFAULT 0,
    `uid`              int(11)      NOT NULL DEFAULT 0,
    `title`            varchar(255) NOT NULL DEFAULT '',
    `body`             longtext,
    `author_email`     varchar(255) DEFAULT '',
    `status`           tinyint(3)   NOT NULL DEFAULT 0,
    `weight`           int(11)      NOT NULL DEFAULT 0,
    `date_created`     int(10) unsigned NOT NULL DEFAULT 0,
    `date_updated`     int(10) unsigned NOT NULL DEFAULT 0,
    `date_publish`     int(10) unsigned NOT NULL DEFAULT 0,
    `date_expire`      int(10) unsigned NOT NULL DEFAULT 0,
    `meta_title`       varchar(255) DEFAULT '',
    `meta_description` text,
    `meta_keywords`    varchar(255) DEFAULT '',
    `short_url`        varchar(255) DEFAULT '',
    `tags_json`        text,
    `row_flag`         varchar(50)  DEFAULT 'active',
    `row_uid`          int(11)      NOT NULL DEFAULT 0,
    `row_dt`           int(10) unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (`article_id`),
    KEY `idx_category` (`category_id`),
    KEY `idx_status` (`status`),
    KEY `idx_uid` (`uid`)
) ENGINE=InnoDB;

CREATE TABLE `mymodule_categories` (
    `category_id` int(11)      NOT NULL AUTO_INCREMENT,
    `parent_id`   int(11)      NOT NULL DEFAULT 0,
    `name`        varchar(255) NOT NULL DEFAULT '',
    `weight`      int(11)      NOT NULL DEFAULT 0,
    PRIMARY KEY (`category_id`),
    KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB;
```

### Key Differences: Demo vs Real Module

| Aspect | This Demo | Real XOOPS Module |
|--------|-----------|-------------------|
| Runs in | PHPUnit (no XOOPS) | XOOPS CMS installation |
| Database | In-memory test stubs | MySQL via XoopsDatabase |
| Entry points | Test methods | index.php, admin/index.php |
| Templates | None (HTML in ObjectTable) | Smarty .html files |
| Auth | AuthMiddleware stub | XOOPS session + group system |
| Config | ConfigManager (code) | xoops_version.php + XOOPS admin UI |
| i18n | Not shown | language/ directory with define() |
| Install | composer autoload | XOOPS module installer reads xoops_version.php |
| Manifest | None needed | xoops_version.php (required) |

### What XMF Adds to a Real Module

All the XMF components from this demo work in real modules too:

- **Container** replaces global variable passing with dependency injection
- **Repository** adds QueryBuilder and change-tracking on top of XoopsPersistableObjectHandler
- **EventBus** replaces ad-hoc callback arrays with typed, prioritized events
- **Pipeline** adds composable middleware for request processing
- **CacheManager** provides tag-based invalidation across multiple backends
- **SmartForm + ObjectTable** auto-generate admin UI from entity field definitions
- **MetaGenerator** handles SEO meta tags from article content
- **Migration** manages schema changes across module versions
- **PreloadEventBridge** lets legacy preload classes work with the new event system
