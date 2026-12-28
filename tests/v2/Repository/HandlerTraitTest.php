<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Repository\HandlerTrait;

final class HandlerTraitTest extends TestCase
{
    public function testLifecycleHooksDefaults(): void
    {
        $handler = new class {
            use HandlerTrait {
                beforeSave as public;
                afterSave as public;
                beforeInsert as public;
                afterInsert as public;
                beforeUpdate as public;
                afterUpdate as public;
                beforeDelete as public;
                afterDelete as public;
            }
        };

        $entity = new \stdClass();
        $this->assertTrue($handler->beforeSave($entity));
        $handler->afterSave($entity); // no exception
        $handler->afterSave($entity, true); // with isNew
        $this->assertTrue($handler->beforeInsert($entity));
        $handler->afterInsert($entity);
        $this->assertTrue($handler->beforeUpdate($entity));
        $handler->afterUpdate($entity);
        $this->assertTrue($handler->beforeDelete($entity));
        $handler->afterDelete($entity);
    }

    public function testInsertCallsBeforeInsertAndAfterInsertForNewEntity(): void
    {
        $log = [];

        $handler = $this->createSpyHandler($log);

        $entity = new \XoopsObject();
        $entity->setNew();

        $handler->insert($entity);

        $this->assertContains('beforeSave', $log);
        $this->assertContains('beforeInsert', $log);
        $this->assertContains('afterInsert', $log);
        $this->assertContains('afterSave:true', $log);
        $this->assertNotContains('beforeUpdate', $log);
        $this->assertNotContains('afterUpdate', $log);
    }

    public function testInsertCallsBeforeUpdateAndAfterUpdateForExistingEntity(): void
    {
        $log = [];

        $handler = $this->createSpyHandler($log);

        $entity = new \XoopsObject();
        $entity->unsetNew();

        $handler->insert($entity);

        $this->assertContains('beforeSave', $log);
        $this->assertContains('beforeUpdate', $log);
        $this->assertContains('afterUpdate', $log);
        $this->assertContains('afterSave:false', $log);
        $this->assertNotContains('beforeInsert', $log);
        $this->assertNotContains('afterInsert', $log);
    }

    public function testBeforeSaveReturningFalsePreventsAllHooks(): void
    {
        $log = [];
        $handler = $this->createSpyHandler($log, blockBeforeSave: true);

        $entity = new \XoopsObject();
        $entity->setNew();

        $result = $handler->insert($entity);

        $this->assertFalse($result);
        $this->assertContains('beforeSave', $log);
        $this->assertNotContains('beforeInsert', $log);
        $this->assertNotContains('afterInsert', $log);
        $this->assertNotContains('afterSave:true', $log);
    }

    public function testBeforeInsertReturningFalePreventsPersistence(): void
    {
        $log = [];
        $handler = $this->createSpyHandler($log, blockBeforeInsert: true);

        $entity = new \XoopsObject();
        $entity->setNew();

        $result = $handler->insert($entity);

        $this->assertFalse($result);
        $this->assertContains('beforeSave', $log);
        $this->assertContains('beforeInsert', $log);
        $this->assertNotContains('afterInsert', $log);
        $this->assertNotContains('afterSave:true', $log);
    }

    public function testBeforeUpdateReturningFalsePreventsPersistence(): void
    {
        $log = [];
        $handler = $this->createSpyHandler($log, blockBeforeUpdate: true);

        $entity = new \XoopsObject();
        $entity->unsetNew();

        $result = $handler->insert($entity);

        $this->assertFalse($result);
        $this->assertContains('beforeSave', $log);
        $this->assertContains('beforeUpdate', $log);
        $this->assertNotContains('afterUpdate', $log);
        $this->assertNotContains('afterSave:false', $log);
    }

    public function testIsNewCapturedBeforeParentInsert(): void
    {
        // Verify that $isNew is true in afterSave even though parent::insert()
        // calls unsetNew() — proving we captured it beforehand.
        $capturedIsNew = null;

        $handler = new class ($capturedIsNew) extends \XoopsPersistableObjectHandler {
            use HandlerTrait;

            /** @var bool|null */
            private $capturedRef;

            public function __construct(?bool &$captured)
            {
                $this->capturedRef = &$captured;
                parent::__construct(
                    \XoopsDatabaseFactory::getDatabaseConnection(),
                    'test_table',
                    \XoopsObject::class,
                    'id',
                    'name',
                );
            }

            protected function afterSave(object $entity, bool $isNew = false): void
            {
                $this->capturedRef = $isNew;
            }
        };

        $entity = new \XoopsObject();
        $entity->setNew();
        $entity->initVar('id', XOBJ_DTYPE_INT, 0);
        $entity->initVar('name', XOBJ_DTYPE_TXTBOX, '');
        $entity->setVar('name', 'test');

        $handler->insert($entity);

        // After parent::insert(), entity.isNew() is false — but our captured value is true
        $this->assertTrue($capturedIsNew, 'isNew should be true in afterSave for a new entity');
        $this->assertFalse($entity->isNew(), 'Entity should no longer be new after insert');
    }

    public function testHookExecutionOrder(): void
    {
        $log = [];
        $handler = $this->createSpyHandler($log);

        // Test insert order
        $entity = new \XoopsObject();
        $entity->setNew();
        $handler->insert($entity);

        $this->assertSame(
            ['beforeSave', 'beforeInsert', 'afterInsert', 'afterSave:true'],
            $log,
        );

        // Test update order
        $log = [];
        $entity2 = new \XoopsObject();
        $entity2->unsetNew();
        $handler->insert($entity2);

        $this->assertSame(
            ['beforeSave', 'beforeUpdate', 'afterUpdate', 'afterSave:false'],
            $log,
        );
    }

    public function testDeleteHooksUnchanged(): void
    {
        $log = [];
        $handler = $this->createSpyHandler($log);

        // Insert first so the entity exists in the store
        $entity = new \XoopsObject();
        $entity->setNew();
        $entity->initVar('id', XOBJ_DTYPE_INT, 0);
        $entity->initVar('name', XOBJ_DTYPE_TXTBOX, '');
        $entity->setVar('name', 'test');
        $handler->insert($entity);

        // Clear the insert log
        $log = [];

        $handler->delete($entity);

        $this->assertContains('beforeDelete', $log);
        $this->assertContains('afterDelete', $log);
    }

    /**
     * Create a spy handler that logs lifecycle hook calls.
     *
     * @param list<string> $log
     */
    private function createSpyHandler(
        array &$log,
        bool $blockBeforeSave = false,
        bool $blockBeforeInsert = false,
        bool $blockBeforeUpdate = false,
    ): \XoopsPersistableObjectHandler {
        return new class (
            $log,
            $blockBeforeSave,
            $blockBeforeInsert,
            $blockBeforeUpdate,
        ) extends \XoopsPersistableObjectHandler {
            use HandlerTrait;

            /** @var list<string> */
            private array $logRef;
            private bool $blockSave;
            private bool $blockInsert;
            private bool $blockUpdate;

            public function __construct(
                array &$log,
                bool $blockSave,
                bool $blockInsert,
                bool $blockUpdate,
            ) {
                $this->logRef = &$log;
                $this->blockSave = $blockSave;
                $this->blockInsert = $blockInsert;
                $this->blockUpdate = $blockUpdate;
                parent::__construct(
                    \XoopsDatabaseFactory::getDatabaseConnection(),
                    'test_table',
                    \XoopsObject::class,
                    'id',
                    'name',
                );
            }

            protected function beforeSave(object $entity): bool
            {
                $this->logRef[] = 'beforeSave';
                return !$this->blockSave;
            }

            protected function afterSave(object $entity, bool $isNew = false): void
            {
                $this->logRef[] = 'afterSave:' . ($isNew ? 'true' : 'false');
            }

            protected function beforeInsert(object $entity): bool
            {
                $this->logRef[] = 'beforeInsert';
                return !$this->blockInsert;
            }

            protected function afterInsert(object $entity): void
            {
                $this->logRef[] = 'afterInsert';
            }

            protected function beforeUpdate(object $entity): bool
            {
                $this->logRef[] = 'beforeUpdate';
                return !$this->blockUpdate;
            }

            protected function afterUpdate(object $entity): void
            {
                $this->logRef[] = 'afterUpdate';
            }

            protected function beforeDelete(object $entity): bool
            {
                $this->logRef[] = 'beforeDelete';
                return true;
            }

            protected function afterDelete(object $entity): void
            {
                $this->logRef[] = 'afterDelete';
            }
        };
    }
}
