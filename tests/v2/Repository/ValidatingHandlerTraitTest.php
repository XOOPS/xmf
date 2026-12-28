<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Repository\HandlerTrait;
use Xmf\Repository\ValidatingHandlerTrait;
use Xmf\Validation\Attribute\Validate;
use Xmf\Validation\Rule\MinLength;
use Xmf\Validation\Rule\Required;

/**
 * Test entity with #[Validate] attributes.
 */
class ValidatedTestEntity extends \XoopsObject
{
    #[Validate(new Required(), new MinLength(3))]
    public string $title {
        get => (string) $this->getVar('title', 'n');
        set { $this->setVar('title', $value); }
    }

    public function __construct()
    {
        $this->initVar('id', XOBJ_DTYPE_INT, 0);
        $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
    }
}

/**
 * Handler that uses both HandlerTrait and ValidatingHandlerTrait.
 */
class ValidatingTestHandler extends \XoopsPersistableObjectHandler
{
    use HandlerTrait;
    use ValidatingHandlerTrait;

    public function __construct(\XoopsDatabase $db)
    {
        parent::__construct($db, 'test_validated', ValidatedTestEntity::class, 'id', 'title');
    }

    protected function beforeSave(object $entity): bool
    {
        $result = $this->validateBeforeSave($entity);
        if ($result->failed()) {
            return false;
        }

        return true;
    }
}

final class ValidatingHandlerTraitTest extends TestCase
{
    private ValidatingTestHandler $handler;

    protected function setUp(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $this->handler = new ValidatingTestHandler($db);
    }

    public function testValidEntityPassesValidation(): void
    {
        $entity = new ValidatedTestEntity();
        $entity->setVar('title', 'Valid Title');

        $result = $this->handler->insert($entity);

        // HandlerTrait::insert returns int (the ID) on success
        self::assertNotFalse($result);
    }

    public function testInvalidEntityFailsValidation(): void
    {
        $entity = new ValidatedTestEntity();
        $entity->setVar('title', ''); // empty, fails Required

        $result = $this->handler->insert($entity);

        // beforeSave returns false → insert returns false
        self::assertFalse($result);
    }

    public function testInvalidEntityTooShort(): void
    {
        $entity = new ValidatedTestEntity();
        $entity->setVar('title', 'AB'); // less than 3, fails MinLength

        $result = $this->handler->insert($entity);

        self::assertFalse($result);
    }

    public function testGetLastValidationResultAfterFailure(): void
    {
        $entity = new ValidatedTestEntity();
        $entity->setVar('title', '');

        $this->handler->insert($entity);

        $validationResult = $this->handler->getLastValidationResult();
        self::assertNotNull($validationResult);
        self::assertTrue($validationResult->failed());
        self::assertGreaterThan(0, $validationResult->count());
    }

    public function testGetLastValidationResultAfterSuccess(): void
    {
        $entity = new ValidatedTestEntity();
        $entity->setVar('title', 'Valid Title');

        $this->handler->insert($entity);

        $validationResult = $this->handler->getLastValidationResult();
        self::assertNotNull($validationResult);
        self::assertTrue($validationResult->passed());
    }

    public function testGetLastValidationResultNullBeforeCall(): void
    {
        self::assertNull($this->handler->getLastValidationResult());
    }

    public function testViolationsContainFieldInfo(): void
    {
        $entity = new ValidatedTestEntity();
        $entity->setVar('title', '');

        $this->handler->insert($entity);

        $result = $this->handler->getLastValidationResult();
        self::assertNotNull($result);

        $violations = $result->getViolationsFor('title');
        self::assertNotEmpty($violations);
        self::assertSame('title', $violations[0]->field);
    }
}
