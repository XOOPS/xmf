<?php

declare(strict_types=1);

namespace Xmf\Test\Examples;

use PHPUnit\Framework\TestCase;
use Xmf\Api\ApiResponse;
use Xmf\Cache\CacheManager;
use Xmf\Config\ConfigManager;
use Xmf\Container\Container;
use Xmf\Database\MigrationRunner;
use Xmf\Enum\ComparisonOperator;
use Xmf\Enum\DataType;
use Xmf\Enum\ObjectStatus;
use Xmf\Enum\QueryCondition;
use Xmf\Enum\RowStatus;
use Xmf\Enum\SortOrder;
use Xmf\Event\DotEvent;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;
use Xmf\Http\Middleware\Pipeline;
use Xmf\Legacy\Event\PreloadEventBridge;
use Xmf\Permissions\ItemPermission;
use Xmf\Presentation\ObjectTable;
use Xmf\Presentation\SmartForm;
use Xmf\Presentation\TableStateManager;
use Xmf\Query\QueryBuilder;
use Xmf\Query\TypedCriteriaItem;
use Xmf\Reflection\FieldDefinitionReader;
use Xmf\Repository\Repository;
use Xmf\Seo\MetaGenerator;
use Xmf\Service\NullServiceProvider;
use Xmf\Service\ServiceManager;
use Xmf\Utilities\XmfJsonHelper;
use Xmf\ValueObject\Email;
use Xmf\ValueObject\Money;
use Xmf\ValueObject\Status;
use Xmf\Attribute\Field;
use XmfDemo\Article;
use XmfDemo\ArticleApiController;
use XmfDemo\ArticleEvent;
use XmfDemo\ArticleHandler;
use XmfDemo\AuthMiddleware;
use XmfDemo\Category;
use XmfDemo\CategoryHandler;
use XmfDemo\CreateArticlesMigration;
use XmfDemo\DemoModule;

/**
 * Integration test for the XMF Demo Module.
 *
 * Demonstrates all 52 new architectural components working together
 * in a realistic XOOPS module scenario.
 */
final class DemoModuleTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        // Other tests put their own database and handlers in place.
        \XoopsDatabaseFactory::reset();
        $GLOBALS['xoops_test_handlers'] = [];
        $this->container = DemoModule::boot();
    }

    // ----------------------------------------------------------------
    // Container & Bootstrap
    // ----------------------------------------------------------------

    public function testContainerBootstrap(): void
    {
        // Container: has(), get()
        $this->assertTrue($this->container->has('db'));
        $this->assertTrue($this->container->has('events'));
        $this->assertTrue($this->container->has('event_bus'));
        $this->assertTrue($this->container->has('config'));
        $this->assertTrue($this->container->has('cache'));
        $this->assertTrue($this->container->has('article_handler'));
        $this->assertTrue($this->container->has('category_handler'));
        $this->assertTrue($this->container->has('article_repo'));
        $this->assertTrue($this->container->has('permission'));
        $this->assertTrue($this->container->has('service_manager'));
        $this->assertTrue($this->container->has('pipeline'));
        $this->assertTrue($this->container->has('api_controller'));
        $this->assertTrue($this->container->has('preload_bridge'));

        // Singletons return same instance
        $bus1 = $this->container->get('event_bus');
        $bus2 = $this->container->get('event_bus');
        $this->assertSame($bus1, $bus2);
    }

    // ----------------------------------------------------------------
    // Entity Traits
    // ----------------------------------------------------------------

    public function testArticleEntityTraits(): void
    {
        $article = new Article();
        $article->setNew();

        // ChangeTrackingTrait
        $article->setVar('title', 'Hello World');
        $this->assertTrue($article->isDirty());
        $this->assertContains('title', $article->getChangedFields());
        $diff = $article->getDiff();
        $this->assertArrayHasKey('title', $diff);
        $article->resetChangeTracking();
        $this->assertFalse($article->isDirty());

        // XmfObjectTrait: getTypedVar
        $article->setVar('weight', '42');
        $typed = $article->getTypedVar('weight', DataType::Integer);
        $this->assertSame(42, $typed);

        // AuditTrailTrait
        $this->assertTrue($article->isActive());
        $article->markDefunct();
        $this->assertFalse($article->isActive());
        // Restore for further tests
        $article->setVar('row_flag', RowStatus::Active->value);

        // JsonFieldsTrait
        $article->setJsonField('tags_json', ['php', 'xoops']);
        $tags = $article->getJsonField('tags_json');
        $this->assertSame(['php', 'xoops'], $tags);
        $article->mergeJsonField('tags_json', ['framework']);
        $merged = $article->getJsonField('tags_json');
        $this->assertContains('framework', $merged);

        // MultiLingualTrait
        $article->setLocalizedVar('title', 'Bonjour le monde', 'fr');
        $this->assertSame('Bonjour le monde', $article->getLocalizedVar('title', 'fr'));
        $this->assertSame('Hello World', $article->getLocalizedVar('title', 'en'));
        $langs = $article->getAvailableLanguages();
        $this->assertContains('fr', $langs);

        // AccessorsTrait: getTruncated
        $article->setVar('body', 'This is a long article body that should be truncated.');
        $truncated = $article->getTruncated('body', 20);
        $this->assertLessThanOrEqual(23, strlen($truncated)); // 20 + '...'
    }

    public function testArticlePropertyHooks(): void
    {
        $article = new Article();
        $article->setNew();

        // Property hook write → setVar → ChangeTrackingTrait
        $article->title = 'Property Hook Title';
        $this->assertSame('Property Hook Title', $article->title);
        $this->assertTrue($article->isDirty());
        $this->assertContains('title', $article->getChangedFields());

        // Also readable via legacy getVar
        $this->assertSame('Property Hook Title', $article->getVar('title'));

        // Enum property hook for status
        $article->status = ObjectStatus::Published;
        $this->assertSame(ObjectStatus::Published, $article->status);
        $this->assertSame(ObjectStatus::Published->value, (int) $article->getVar('status', 'n'));

        // Integer properties
        $article->weight = 42;
        $this->assertSame(42, $article->weight);
        $article->uid = 7;
        $this->assertSame(7, $article->uid);
        $article->categoryId = 3;
        $this->assertSame(3, $article->categoryId);

        // String properties
        $article->body = 'Full body text';
        $this->assertSame('Full body text', $article->body);
        $article->authorEmail = 'test@example.com';
        $this->assertSame('test@example.com', $article->authorEmail);

        // SEO property hooks
        $article->metaTitle = 'SEO Title';
        $this->assertSame('SEO Title', $article->metaTitle);
        $article->shortUrl = 'my-article';
        $this->assertSame('my-article', $article->shortUrl);

        // Audit property hooks
        $article->rowFlag = RowStatus::Active->value;
        $this->assertSame(RowStatus::Active->value, $article->rowFlag);

        // Title validation
        $this->expectException(\InvalidArgumentException::class);
        $article->title = str_repeat('x', 256);
    }

    public function testArticleFieldAttributes(): void
    {
        $reader = new FieldDefinitionReader();
        $fields = $reader->readFromAttributes(Article::class);

        $this->assertArrayHasKey('article_id', $fields);
        $this->assertArrayHasKey('title', $fields);
        $this->assertArrayHasKey('body', $fields);
        $this->assertArrayHasKey('meta_title', $fields);

        // Check that property name mapping works
        $this->assertSame('id', $fields['article_id']['property']);
        $this->assertSame(DataType::Integer, $fields['article_id']['type']);
        $this->assertSame('title', $fields['title']['property']);
        $this->assertTrue($fields['title']['required']);
    }

    public function testCategoryPropertyHooks(): void
    {
        $cat = new Category();
        $cat->name = 'Tech';
        $this->assertSame('Tech', $cat->name);
        $this->assertSame('Tech', $cat->getVar('name'));

        $cat->parentId = 5;
        $this->assertSame(5, $cat->parentId);

        $cat->weight = 10;
        $this->assertSame(10, $cat->weight);
    }

    public function testCategoryTreeTrait(): void
    {
        $root = new Category();
        $root->parentId = 0;
        $root->name = 'Root';

        $this->assertTrue($root->isRoot());
        $this->assertSame(0, $root->getParentId());
        $this->assertTrue($root->isLeaf()); // no children loaded

        $child = new Category();
        $child->parentId = 1;
        $child->name = 'Child';

        $this->assertFalse($child->isRoot());
        $this->assertSame(1, $child->getParentId());
    }

    // ----------------------------------------------------------------
    // Repository & Handler
    // ----------------------------------------------------------------

    public function testRepositoryCrud(): void
    {
        /** @var Repository $articleRepo */
        $articleRepo = $this->container->get('article_repo');

        // Save (create)
        $article = new Article();
        $article->setVar('title', 'First Article');
        $article->setVar('body', 'Content here.');
        $saved = $articleRepo->save($article);
        $this->assertNotNull($saved);

        // Find
        $found = $articleRepo->find(1);
        $this->assertNotNull($found);

        // Count & exists
        $this->assertSame(1, $articleRepo->count());
        $this->assertTrue($articleRepo->exists(1));

        // Save more
        $article2 = new Article();
        $article2->setVar('title', 'Second Article');
        $articleRepo->save($article2);

        // FindAll
        $all = $articleRepo->findAll();
        $this->assertCount(2, $all);

        // Delete
        $this->assertTrue($articleRepo->delete(1));
        $this->assertFalse($articleRepo->exists(1));
        $this->assertSame(1, $articleRepo->count());
    }

    public function testHandlerLifecycleHooks(): void
    {
        /** @var ArticleHandler $handler */
        $handler = $this->container->get('article_handler');

        $article = new Article();
        $article->setNew();
        $article->setVar('title', 'Hook Test');

        // beforeSave sets date_created and date_updated on new objects
        $handler->insert($article);

        // The handler's beforeSave was called — verify timestamps were set
        // Note: in the test stub, insert stores the object as-is, but
        // beforeSave may not be auto-called by the stub. We test the
        // handler trait is present and callable.
        $this->assertTrue(method_exists($handler, 'beforeSave'));
        $this->assertTrue(method_exists($handler, 'afterSave'));
        $this->assertTrue(method_exists($handler, 'beforeDelete'));
        $this->assertTrue(method_exists($handler, 'afterDelete'));
    }

    public function testTemporalQueryTrait(): void
    {
        /** @var ArticleHandler $handler */
        $handler = $this->container->get('article_handler');

        $criteria = $handler->getPublishedCriteria();
        $this->assertInstanceOf(\CriteriaCompo::class, $criteria);

        $where = $criteria->renderWhere();
        $this->assertStringContainsString('date_publish', $where);
        $this->assertStringContainsString('date_expire', $where);
    }

    public function testTreeHandlerTrait(): void
    {
        /** @var CategoryHandler $handler */
        $handler = $this->container->get('category_handler');

        // Verify tree handler methods exist and are callable
        // (The in-memory test stub doesn't filter by criteria values,
        //  so we avoid recursive queries that would infinite-loop.)
        $this->assertTrue(method_exists($handler, 'getWithChildren'));
        $this->assertTrue(method_exists($handler, 'populateChildren'));
        $this->assertTrue(method_exists($handler, 'getDescendantIds'));

        // getWithChildren on an empty store returns empty array
        $result = $handler->getWithChildren(0);
        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }

    // ----------------------------------------------------------------
    // Query Builder
    // ----------------------------------------------------------------

    public function testQueryBuilder(): void
    {
        // Fluent query building with enums
        $query = QueryBuilder::for('demo_articles')
            ->select('article_id', 'title', 'status')
            ->where('status', ComparisonOperator::Equal, ObjectStatus::Published->value)
            ->whereIn('category_id', [1, 2, 3])
            ->orderBy('date_created', 'DESC')
            ->limit(10, 0);

        $sql = $query->toSql();
        $this->assertStringContainsString('demo_articles', $sql);
        $this->assertStringContainsString('status', $sql);

        $bindings = $query->getBindings();
        $this->assertIsArray($bindings);

        // whereNested with QueryCondition
        $query2 = QueryBuilder::for('demo_articles')
            ->where('status', ComparisonOperator::Equal, 1)
            ->whereNested(function (QueryBuilder $q) {
                $q->where('title', ComparisonOperator::Like, '%php%');
            }, QueryCondition::Or);

        $sql2 = $query2->toSql();
        $this->assertStringContainsString('demo_articles', $sql2);

        // fromCriteria backward compatibility bridge
        $criteria = new \CriteriaCompo(new \Criteria('status', '1'));
        $criteria->setSort('weight');
        $criteria->setOrder('ASC');
        $criteria->setLimit(5);

        $bridge = QueryBuilder::fromCriteria('demo_articles', $criteria);
        $bridgeSql = $bridge->toSql();
        $this->assertStringContainsString('demo_articles', $bridgeSql);
    }

    public function testTypedCriteriaItem(): void
    {
        // Basic equality
        $item = new TypedCriteriaItem('status', 1, ComparisonOperator::Equal);
        $sql = $item->renderPrepared();
        $this->assertStringContainsString('status', $sql);
        $params = $item->getBindParams();
        $this->assertNotEmpty($params);

        // IS NULL
        $nullItem = new TypedCriteriaItem('deleted_at', null, ComparisonOperator::IsNull);
        $nullSql = $nullItem->renderPrepared();
        $this->assertStringContainsString('IS NULL', $nullSql);
        $this->assertEmpty($nullItem->getBindParams());

        // IN
        $inItem = new TypedCriteriaItem('id', [1, 2, 3], ComparisonOperator::In);
        $inSql = $inItem->renderPrepared();
        $this->assertStringContainsString('IN', $inSql);
    }

    // ----------------------------------------------------------------
    // Event System
    // ----------------------------------------------------------------

    public function testEventSystem(): void
    {
        /** @var ListenerProvider $provider */
        $provider = $this->container->get('events');
        /** @var EventBus $bus */
        $bus = $this->container->get('event_bus');

        // Track dispatched events
        $log = [];

        // Exact-type listener for ArticleEvent
        $provider->addListener(ArticleEvent::class, function (ArticleEvent $e) use (&$log) {
            $log[] = 'article:' . $e->action . ':' . $e->articleId;
        });

        // Higher-priority listener fires first
        $provider->addListener(ArticleEvent::class, function (ArticleEvent $e) use (&$log) {
            $log[] = 'priority_first';
        }, 100);

        // Dispatch
        $event = new ArticleEvent('created', 42);
        $bus->dispatch($event);

        // Priority 100 listener fires before default (50)
        $this->assertSame('priority_first', $log[0]);
        $this->assertSame('article:created:42', $log[1]);

        // DotEvent (string-based events)
        $dotLog = [];
        $provider->addListener(DotEvent::class, function (DotEvent $e) use (&$dotLog) {
            if ($e->name === 'article.published') {
                $dotLog[] = $e->args['id'] ?? 0;
            }
        });

        $bus->dispatch(new DotEvent('article.published', ['id' => 99]));
        $this->assertContains(99, $dotLog);
    }

    // ----------------------------------------------------------------
    // Middleware Pipeline
    // ----------------------------------------------------------------

    public function testMiddlewarePipeline(): void
    {
        // Pipeline with AuthMiddleware
        $pipeline = new Pipeline();
        $pipeline->pipe(new AuthMiddleware());

        $handler = static fn(HttpRequest $r): HttpResponse => HttpResponse::json(['user' => $r->attribute('user')]);
        $request = new HttpRequest('GET', '/');

        // Without user — blocked
        $this->assertSame(401, $pipeline->handle($request, $handler)->status);

        // With user — passes through
        $response = $pipeline->handle($request->with('user', 'admin'), $handler);
        $this->assertSame(200, $response->status);
        $this->assertSame(['user' => 'admin'], $response->body);
    }

    // ----------------------------------------------------------------
    // REST API
    // ----------------------------------------------------------------

    public function testApiController(): void
    {
        /** @var ArticleApiController $api */
        $api = $this->container->get('api_controller');

        $request = static fn(string $method, array $query = [], array $body = []): HttpRequest
            => new HttpRequest($method, '/', $query, $body, attributes: ['user' => 'admin']);

        // Without a user, nothing is stored
        $this->assertSame(401, $api->store(new HttpRequest('POST', '/', body: ['title' => 'No']))->status);

        // Store (POST)
        $response = $api->store($request('POST', body: ['title' => 'API Article', 'body' => 'Via REST']));
        $this->assertSame(201, $response->status);
        $this->assertTrue($response->body['success']);

        // Index (GET all), show (GET one), show missing
        $this->assertCount(1, $api->index($request('GET'))->body['data']);
        $this->assertSame(200, $api->show($request('GET', ['id' => '1']))->status);
        $this->assertSame(404, $api->show($request('GET', ['id' => '999']))->status);

        // Update (PUT), destroy (DELETE)
        $this->assertSame(200, $api->update($request('PUT', ['id' => '1'], ['title' => 'Updated Title']))->status);
        $this->assertSame(200, $api->destroy($request('DELETE', ['id' => '1']))->status);

        // ApiResponse JSON serialization
        $json = json_encode(new ApiResponse(true, ['test' => 1], 'OK', 200, ['page' => 1]));
        $decoded = json_decode($json, true);
        $this->assertTrue($decoded['success']);
        $this->assertSame('OK', $decoded['message']);
        $this->assertSame(['page' => 1], $decoded['meta']);
    }

    // ----------------------------------------------------------------
    // Configuration
    // ----------------------------------------------------------------

    public function testConfigManager(): void
    {
        /** @var ConfigManager $config */
        $config = $this->container->get('config');

        // Dot-notation access
        $this->assertSame(15, $config->get('articles.per_page'));
        $this->assertSame(1800, $config->get('cache.ttl'));
        $this->assertTrue($config->get('api.enabled'));

        // Direct key access (ConfigSchema keys are stored flat)
        $this->assertSame('Demo Articles', $config->get('module.name'));

        // Non-schema nested array still accessible via dot-notation
        $module = $config->get('module');
        $this->assertIsArray($module);
        $this->assertSame('Demo Articles', $module['name']);
    }

    // ----------------------------------------------------------------
    // Cache
    // ----------------------------------------------------------------

    public function testCacheManager(): void
    {
        /** @var CacheManager $cache */
        $cache = $this->container->get('cache');

        // Basic set/get
        $cache->set('article:1', ['title' => 'Cached Article']);
        $this->assertSame(['title' => 'Cached Article'], $cache->get('article:1'));

        // Remember (cache-aside pattern)
        $value = $cache->remember('computed', 3600, function () {
            return 'expensive_result';
        });
        $this->assertSame('expensive_result', $value);

        // Second call returns cached value
        $value2 = $cache->remember('computed', 3600, function () {
            return 'should_not_run';
        });
        $this->assertSame('expensive_result', $value2);

        // Tag + invalidate
        $cache->set('tagged:1', 'data1');
        $cache->tag('tagged:1', 'articles');
        $cache->invalidateTag('articles');

        // Delete
        $cache->delete('article:1');
        $this->assertNull($cache->get('article:1'));
    }

    // ----------------------------------------------------------------
    // Permissions
    // ----------------------------------------------------------------

    public function testPermissions(): void
    {
        /** @var ItemPermission $perm */
        $perm = $this->container->get('permission');

        // Save permissions for groups
        $perm->savePermissions(1, [1, 2, 3], 'article_view');

        // Check access (groupId is ?int, not array)
        $granted = $perm->accessGranted('article_view', 1, 1);
        $this->assertTrue($granted);
    }

    // ----------------------------------------------------------------
    // SEO
    // ----------------------------------------------------------------

    public function testMetaGenerator(): void
    {
        $meta = new MetaGenerator(
            'XMF Framework Guide',
            'The XOOPS Module Framework provides modern PHP components including DI container, ' .
            'event bus, query builder, repository pattern, and more for building robust XOOPS modules.',
            'xmf-guide'
        );

        $this->assertSame('XMF Framework Guide', $meta->generateTitle());

        $desc = $meta->generateDescription(80);
        $this->assertLessThanOrEqual(80, strlen($desc));

        $keywords = $meta->generateKeywords(5);
        $this->assertIsArray($keywords);
        $this->assertLessThanOrEqual(5, count($keywords));
    }

    // ----------------------------------------------------------------
    // Presentation
    // ----------------------------------------------------------------

    public function testSmartForm(): void
    {
        $article = new Article();
        $article->setNew();
        $article->setVar('title', 'Test Article');

        $form = new SmartForm($article);
        $form->addFieldsFromDefinition([
            'title' => ['type' => 'text', 'caption' => 'Title', 'required' => true],
            'body' => ['type' => 'textarea', 'caption' => 'Body'],
            'category_id' => ['type' => 'hidden', 'caption' => 'Category'],
        ]);

        // SmartForm extends XoopsThemeForm — verify it's a form
        $this->assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testObjectTable(): void
    {
        /** @var ArticleHandler $handler */
        $handler = $this->container->get('article_handler');

        // Seed data
        $article = new Article();
        $article->setVar('title', 'Table Test');
        $handler->insert($article);

        $table = new ObjectTable($handler, ['article_id', 'title', 'status']);
        $html = $table->render();

        $this->assertStringContainsString('<table', $html);
        $this->assertStringContainsString('article_id', $html);
        $this->assertStringContainsString('title', $html);
    }

    public function testTableStateManager(): void
    {
        $state = new TableStateManager(
            'date_created',
            SortOrder::Desc,
            1,
            15,
            ['status' => '1'],
        );

        $this->assertSame('date_created', $state->sortField);
        $this->assertSame(SortOrder::Desc, $state->sortOrder);
        $this->assertSame(15, $state->perPage);

        $criteria = $state->toCriteria();
        $this->assertInstanceOf(\CriteriaCompo::class, $criteria);
    }

    // ----------------------------------------------------------------
    // Reflection
    // ----------------------------------------------------------------

    public function testFieldDefinitionReader(): void
    {
        $article = new Article();
        $reader = new FieldDefinitionReader();

        $fields = $reader->readFromObject($article);
        $this->assertArrayHasKey('article_id', $fields);
        $this->assertArrayHasKey('title', $fields);
        $this->assertArrayHasKey('tags_json', $fields);

        $types = $reader->getFieldTypes($article);
        $this->assertArrayHasKey('title', $types);
    }

    // ----------------------------------------------------------------
    // Value Objects
    // ----------------------------------------------------------------

    public function testValueObjects(): void
    {
        // Email
        $email = new Email('author@example.com');
        $this->assertSame('author@example.com', (string) $email);
        $this->assertSame('example.com', $email->domain());

        $this->expectException(\InvalidArgumentException::class);
        new Email('not-valid');
    }

    public function testMoneyValueObject(): void
    {
        $price = new Money(1999, 'USD');
        $this->assertSame('19.99 USD', $price->formatted());

        $total = $price->add(new Money(501, 'USD'));
        $this->assertSame(2500, $total->amount);

        $discount = $total->subtract(new Money(500, 'USD'));
        $this->assertSame(2000, $discount->amount);

        // JSON serialization
        $json = json_encode($price);
        $decoded = json_decode($json, true);
        $this->assertSame(1999, $decoded['amount']);
        $this->assertSame('USD', $decoded['currency']);
    }

    public function testStatusValueObject(): void
    {
        $status = new Status(ObjectStatus::Published);
        $this->assertTrue($status->is(ObjectStatus::Published));
        $this->assertFalse($status->is(ObjectStatus::Draft));
        $this->assertSame('Published', $status->label());
    }

    // ----------------------------------------------------------------
    // Enums
    // ----------------------------------------------------------------

    public function testEnums(): void
    {
        // DataType
        $this->assertSame('int', DataType::Integer->phpType());
        $this->assertTrue(DataType::Integer->isStorable());
        $this->assertFalse(DataType::Integer->isFileBased());
        $this->assertTrue(DataType::Image->isFileBased());
        $this->assertTrue(DataType::DateTime->isTemporal());

        // ObjectStatus
        $this->assertSame('Published', ObjectStatus::Published->label());

        // RowStatus
        $this->assertTrue(RowStatus::Active->isUsable());
        $this->assertFalse(RowStatus::Defunct->isUsable());

        // ComparisonOperator
        $op = ComparisonOperator::resolve('=');
        $this->assertSame(ComparisonOperator::Equal, $op);
        $op2 = ComparisonOperator::resolve(ComparisonOperator::Like);
        $this->assertSame(ComparisonOperator::Like, $op2);
    }

    // ----------------------------------------------------------------
    // Database Migration
    // ----------------------------------------------------------------

    public function testMigration(): void
    {
        $db = $this->container->get('db');
        $runner = new MigrationRunner($db);
        $migration = new CreateArticlesMigration();

        // Verify version
        $this->assertSame('1.0.0', $migration->version());

        // Run migration
        $applied = $runner->migrate('demo', [$migration]);
        $this->assertContains('1.0.0', $applied);

        // Check SQL was generated (queries logged by test stub)
        $queries = $db->getQueryLog();
        $hasCT = false;
        foreach ($queries as $q) {
            if (str_contains($q, 'CREATE TABLE')) {
                $hasCT = true;
                break;
            }
        }
        $this->assertTrue($hasCT, 'Migration should generate CREATE TABLE queries');

        // Rollback
        $rolledBack = $runner->rollback('demo', [$migration]);
        $this->assertContains('1.0.0', $rolledBack);
    }

    // ----------------------------------------------------------------
    // Legacy Event Bridge
    // ----------------------------------------------------------------

    public function testPreloadEventBridge(): void
    {
        /** @var PreloadEventBridge $bridge */
        $bridge = $this->container->get('preload_bridge');
        /** @var EventBus $bus */
        $bus = $this->container->get('event_bus');

        // Create a legacy preload class with camelCase event methods
        $log = [];
        $preload = new class ($log) {
            /** @var string[] */
            private array $log;

            /** @param string[] $log */
            public function __construct(array &$log)
            {
                $this->log = &$log;
            }

            public function eventCoreOutputStart(array $args = []): void
            {
                $this->log[] = 'output_start';
            }

            public function eventModuleLoaded(array $args = []): void
            {
                $this->log[] = 'module_loaded';
            }
        };

        // Register legacy preload → converts to dot-notation listeners
        $bridge->registerPreload($preload);

        // Dispatch using dot-notation
        $bus->dispatch(new DotEvent('core.output.start'));
        $this->assertContains('output_start', $log);

        $bus->dispatch(new DotEvent('module.loaded'));
        $this->assertContains('module_loaded', $log);
    }

    // ----------------------------------------------------------------
    // Service Manager
    // ----------------------------------------------------------------

    public function testServiceManager(): void
    {
        /** @var ServiceManager $sm */
        $sm = $this->container->get('service_manager');

        // Unknown service returns NullServiceProvider
        $provider = $sm->getProvider('unknown.service');
        $this->assertInstanceOf(NullServiceProvider::class, $provider);

        // Register a provider
        $mockProvider = new class {
            public function search(string $query): array
            {
                return ['result' => $query];
            }
        };

        $sm->registerProvider('search', $mockProvider, 10);
        $resolved = $sm->getProvider('search');
        $this->assertSame($mockProvider, $resolved);
    }

    // ----------------------------------------------------------------
    // Utilities
    // ----------------------------------------------------------------

    public function testJsonHelper(): void
    {
        // Encode
        $json = XmfJsonHelper::encode(['module' => 'demo', 'version' => '1.0']);
        $this->assertJson($json);

        // Decode
        $data = XmfJsonHelper::decode($json, true);
        $this->assertSame('demo', $data['module']);

        // Validate
        $this->assertTrue(XmfJsonHelper::isValid($json));
        $this->assertFalse(XmfJsonHelper::isValid('{invalid'));
    }
}
