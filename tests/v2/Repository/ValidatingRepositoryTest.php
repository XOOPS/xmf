<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Object\ChangeTrackingTrait;
use Xmf\Object\DirtyTrackable;
use Xmf\Repository\Repository;
use Xmf\Repository\ValidatingRepository;
use Xmf\Validation\Rule\MinLength;
use Xmf\Validation\Rule\Required;
use Xmf\Validation\ValidationException;
use Xmf\Validation\Validator;
use XoopsSqliteDatabase;

final class ValidatingRepositoryTest extends TestCase
{
    private function createDb(): XoopsSqliteDatabase
    {
        $db = XoopsSqliteDatabase::create();
        $db->exec("CREATE TABLE articles (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL DEFAULT '', body TEXT DEFAULT '')");
        \XoopsDatabaseFactory::setDatabaseConnection($db);

        return $db;
    }

    private function createTrackableEntity(): DirtyTrackable
    {
        return new class extends \XoopsObject implements DirtyTrackable {
            use ChangeTrackingTrait;

            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
                $this->initVar('body', XOBJ_DTYPE_TXTAREA, '');
            }
        };
    }

    private function createPlainEntity(): \XoopsObject
    {
        return new class extends \XoopsObject {
            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
                $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
            }
        };
    }

    private function createValidator(): Validator
    {
        $v = new Validator();
        $v->addRule('title', new Required());
        $v->addRule('title', new MinLength(3));

        return $v;
    }

    public function testNoDirtyFieldsPassesWithoutValidation(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $entity = $this->createTrackableEntity();
        $entity->setVar('title', 'Hello World');
        // Reset tracking to simulate "no dirty fields"
        $entity->resetChangeTracking();

        $this->assertFalse($entity->isDirty());
        // Save should pass — no validation triggered
        $result = $repo->save($entity);
        $this->assertSame($entity, $result);
    }

    public function testDirtyFieldsValidPassesThroughToInner(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $entity = $this->createTrackableEntity();
        $entity->setVar('title', 'Valid Title');

        $result = $repo->save($entity);
        $this->assertSame($entity, $result);
    }

    public function testDirtyFieldsInvalidThrowsValidationException(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $entity = $this->createTrackableEntity();
        $entity->setVar('title', 'ab'); // Too short (min 3)

        $this->expectException(ValidationException::class);
        $repo->save($entity);
    }

    public function testUnchangedLegacyInvalidFieldsNotValidated(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $entity = $this->createTrackableEntity();
        // Load invalid title (simulates hydrated from DB)
        $entity->loadVar('title', 'ab');
        // Only change body — title is unchanged legacy data
        $entity->setVar('body', 'Some content');

        // Should pass because only 'body' is dirty, and body has no rules
        $result = $repo->save($entity);
        $this->assertSame($entity, $result);
    }

    public function testEntityWithoutDirtyTrackableSkipsValidation(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createPlainEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $entity = $this->createPlainEntity();
        $entity->setVar('title', 'ab'); // Would fail validation, but DirtyTrackable not implemented

        // Should pass — validation skipped entirely for non-DirtyTrackable entities
        $result = $repo->save($entity);
        $this->assertSame($entity, $result);
    }

    public function testFindDelegatesToInner(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $this->assertNull($repo->find(999));
    }

    public function testCountDelegatesToInner(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $this->assertSame(0, $repo->count());
    }

    public function testExistsDelegatesToInner(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        $this->assertFalse($repo->exists(999));
    }

    public function testDeleteDelegatesToInner(): void
    {
        $db = $this->createDb();
        $handler = new \XoopsPersistableObjectHandler($db, 'articles', get_class($this->createTrackableEntity()), 'id', 'title');
        $inner = new Repository($handler, $db);
        $repo = new ValidatingRepository($inner, $this->createValidator());

        // Delete non-existent returns false
        $this->assertFalse($repo->delete(999));
    }
}
