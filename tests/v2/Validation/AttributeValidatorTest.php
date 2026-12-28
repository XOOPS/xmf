<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\TestCase;
use Xmf\Validation\Attribute\Validate;
use Xmf\Validation\AttributeValidator;
use Xmf\Validation\Rule\MaxLength;
use Xmf\Validation\Rule\MinLength;
use Xmf\Validation\Rule\Required;

/**
 * Plain PHP object with #[Validate] attributes for testing.
 */
class PlainValidatedEntity
{
    #[Validate(new Required(), new MinLength(3), new MaxLength(100))]
    public string $title = '';

    #[Validate(new Required())]
    public string $body = '';

    public string $noValidation = '';
}

/**
 * XoopsObject with #[Validate] attributes for testing.
 */
class ValidatedXoopsEntity extends \XoopsObject
{
    #[Validate(new Required(), new MinLength(3))]
    public string $title {
        get => (string) $this->getVar('title', 'n');
        set { $this->setVar('title', $value); }
    }

    #[Validate(new Required())]
    public string $body {
        get => (string) $this->getVar('body', 'n');
        set { $this->setVar('body', $value); }
    }

    #[Validate(new MaxLength(500))]
    public string $excerpt {
        get => (string) $this->getVar('excerpt', 'n');
        set { $this->setVar('excerpt', $value); }
    }

    public string $unvalidated {
        get => (string) $this->getVar('unvalidated', 'n');
        set { $this->setVar('unvalidated', $value); }
    }

    public function __construct()
    {
        $this->initVar('title', XOBJ_DTYPE_TXTBOX, '');
        $this->initVar('body', XOBJ_DTYPE_TXTAREA, '');
        $this->initVar('excerpt', XOBJ_DTYPE_TXTBOX, '');
        $this->initVar('unvalidated', XOBJ_DTYPE_TXTBOX, '');
    }
}

final class AttributeValidatorTest extends TestCase
{
    // ----------------------------------------------------------------
    // Plain object tests
    // ----------------------------------------------------------------

    public function testPlainObjectPassesWithValidData(): void
    {
        $entity = new PlainValidatedEntity();
        $entity->title = 'Hello World';
        $entity->body = 'Some content';

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->passed());
        self::assertSame(0, $result->count());
    }

    public function testPlainObjectFailsOnEmptyRequired(): void
    {
        $entity = new PlainValidatedEntity();
        // title and body are empty strings

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->failed());
        // Required fails for both title and body
        self::assertGreaterThanOrEqual(2, $result->count());
    }

    public function testPlainObjectFailsOnMinLength(): void
    {
        $entity = new PlainValidatedEntity();
        $entity->title = 'AB'; // less than 3
        $entity->body = 'content';

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->failed());
        $violations = $result->getViolationsFor('title');
        self::assertNotEmpty($violations);
    }

    public function testPlainObjectFailsOnMaxLength(): void
    {
        $entity = new PlainValidatedEntity();
        $entity->title = str_repeat('x', 101); // exceeds 100
        $entity->body = 'content';

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->failed());
        $violations = $result->getViolationsFor('title');
        self::assertNotEmpty($violations);
    }

    public function testPlainObjectSkipsUnvalidatedFields(): void
    {
        $entity = new PlainValidatedEntity();
        $entity->title = 'Valid Title';
        $entity->body = 'Valid Body';
        $entity->noValidation = ''; // no rules, should be ignored

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->passed());
    }

    // ----------------------------------------------------------------
    // XoopsObject tests
    // ----------------------------------------------------------------

    public function testXoopsObjectPassesWithValidData(): void
    {
        $entity = new ValidatedXoopsEntity();
        $entity->setVar('title', 'Hello World');
        $entity->setVar('body', 'Some content');
        $entity->setVar('excerpt', 'Short');

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->passed());
    }

    public function testXoopsObjectFailsOnEmptyRequired(): void
    {
        $entity = new ValidatedXoopsEntity();
        // All empty by default

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->failed());
        // title: Required + MinLength, body: Required = at least 2 violations
        self::assertGreaterThanOrEqual(2, $result->count());
    }

    public function testXoopsObjectFailsOnMinLength(): void
    {
        $entity = new ValidatedXoopsEntity();
        $entity->setVar('title', 'Hi'); // less than 3
        $entity->setVar('body', 'content');

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->failed());
        $violations = $result->getViolationsFor('title');
        self::assertNotEmpty($violations);
    }

    public function testXoopsObjectExcerptMaxLength(): void
    {
        $entity = new ValidatedXoopsEntity();
        $entity->setVar('title', 'Valid Title');
        $entity->setVar('body', 'Valid body');
        $entity->setVar('excerpt', str_repeat('a', 501)); // exceeds 500

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->failed());
        $violations = $result->getViolationsFor('excerpt');
        self::assertNotEmpty($violations);
    }

    public function testXoopsObjectExcerptPassesWithinLimit(): void
    {
        $entity = new ValidatedXoopsEntity();
        $entity->setVar('title', 'Valid Title');
        $entity->setVar('body', 'Valid body');
        $entity->setVar('excerpt', str_repeat('a', 500)); // exactly 500

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->passed());
    }

    public function testXoopsObjectUnvalidatedFieldIgnored(): void
    {
        $entity = new ValidatedXoopsEntity();
        $entity->setVar('title', 'Valid');
        $entity->setVar('body', 'Content');
        $entity->setVar('unvalidated', '');

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->passed());
    }

    // ----------------------------------------------------------------
    // buildValidator tests
    // ----------------------------------------------------------------

    public function testBuildValidatorReturnsValidatorAndFields(): void
    {
        [$validator, $fields] = AttributeValidator::buildValidator(PlainValidatedEntity::class);

        self::assertInstanceOf(\Xmf\Validation\Validator::class, $validator);
        self::assertContains('title', $fields);
        self::assertContains('body', $fields);
        self::assertNotContains('noValidation', $fields);
    }

    public function testBuildValidatorWorksWithData(): void
    {
        [$validator] = AttributeValidator::buildValidator(PlainValidatedEntity::class);

        $result = $validator->validate([
            'title' => 'Hello',
            'body' => 'Content',
        ]);

        self::assertTrue($result->passed());
    }

    public function testBuildValidatorDetectsFailures(): void
    {
        [$validator] = AttributeValidator::buildValidator(PlainValidatedEntity::class);

        $result = $validator->validate([
            'title' => '',
            'body' => '',
        ]);

        self::assertTrue($result->failed());
    }

    // ----------------------------------------------------------------
    // Edge cases
    // ----------------------------------------------------------------

    public function testObjectWithNoValidateAttributes(): void
    {
        $entity = new class {
            public string $name = '';
        };

        $result = AttributeValidator::validate($entity);

        self::assertTrue($result->passed());
        self::assertSame(0, $result->count());
    }

    public function testCollectsAllViolationsNotFailFast(): void
    {
        $entity = new PlainValidatedEntity();
        // title: empty → Required fails, MinLength skips (empty not string length issue for MinLength)
        // body: empty → Required fails

        $result = AttributeValidator::validate($entity);

        // Should have at least 2 violations (one per required field)
        self::assertGreaterThanOrEqual(2, $result->count());
    }
}
