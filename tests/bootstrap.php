<?php
declare(strict_types=1);

/**
 * PHPUnit Bootstrap — loads Composer autoloader + XOOPS behavioral stubs + test fixtures.
 */

// Composer autoloader (PSR-4 for Xmf\ and Xmf\Test\ namespaces)
require_once dirname(__DIR__) . '/vendor/autoload.php';

// XOOPS behavioral stubs (XoopsObject, CriteriaCompo, handlers, etc.)
require_once __DIR__ . '/stubs/xoops_bootstrap.php';

// SQLite-backed XoopsDatabase for the integration tests
require_once __DIR__ . '/stubs/XoopsSqliteDatabase.php';

// Autoloader of the example module, used by integration-style unit tests.
spl_autoload_register(static function (string $class): void {
    $prefix = 'XmfDemo\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/examples/demo-module/src/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// Test fixtures (pre-built domain objects)
require_once __DIR__ . '/fixtures/TestArticle.php';
require_once __DIR__ . '/fixtures/TestCategory.php';
require_once __DIR__ . '/fixtures/TestUser.php';
require_once __DIR__ . '/fixtures/TestArticleHandler.php';
require_once __DIR__ . '/fixtures/TestCategoryHandler.php';
require_once __DIR__ . '/fixtures/TestPropWidget.php';
require_once __DIR__ . '/fixtures/ConcreteTestWidget.php';
require_once __DIR__ . '/fixtures/DiscoverableTestWidget.php';

// Testing support utilities (Xmf\Testing namespace)
require_once __DIR__ . '/support/InMemoryRepository.php';
require_once __DIR__ . '/support/FakeEventBus.php';
require_once __DIR__ . '/support/RecordingEventBus.php';
require_once __DIR__ . '/support/DomainAssertions.php';
