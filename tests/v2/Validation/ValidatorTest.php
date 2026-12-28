<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Validation\Event\ValidationFailed;
use Xmf\Validation\Event\ValidationPassed;
use Xmf\Validation\Rule\MaxLength;
use Xmf\Validation\Rule\MinLength;
use Xmf\Validation\Rule\Required;
use Xmf\Validation\Validator;

#[CoversClass(Validator::class)]
final class ValidatorTest extends TestCase
{
    #[Test]
    public function validateWithNoRulesReturnsPassedResult(): void
    {
        $validator = new Validator();
        $result = $validator->validate(['title' => 'Hello']);

        self::assertTrue($result->passed());
    }

    #[Test]
    public function validateWithPassingRuleReturnsPassed(): void
    {
        $validator = new Validator();
        $validator->addRule('title', new Required());

        $result = $validator->validate(['title' => 'Hello']);

        self::assertTrue($result->passed());
    }

    #[Test]
    public function validateWithFailingRuleReturnsFailed(): void
    {
        $validator = new Validator();
        $validator->addRule('title', new Required());

        $result = $validator->validate(['title' => '']);

        self::assertTrue($result->failed());
        self::assertSame(1, $result->count());
        self::assertSame('title', $result->getViolations()[0]->field);
    }

    #[Test]
    public function validateCollectsAllViolations(): void
    {
        $validator = new Validator();
        $validator->addRule('title', new Required());
        $validator->addRule('email', new Required());
        $validator->addRule('name', new MinLength(3));

        $result = $validator->validate([
            'title' => '',
            'email' => null,
            'name' => 'ab',
        ]);

        self::assertSame(3, $result->count());
    }

    #[Test]
    public function multipleRulesPerFieldAllExecute(): void
    {
        $validator = new Validator();
        $validator->addRule('title', new Required());
        $validator->addRule('title', new MinLength(5));
        $validator->addRule('title', new MaxLength(3));

        // 'ab' fails Required? No — 'ab' is not empty, passes Required.
        // 'ab' fails MinLength(5) and passes MaxLength(3).
        $result = $validator->validate(['title' => 'ab']);

        self::assertSame(1, $result->count());
        self::assertSame('min_length', $result->getViolations()[0]->rule);
    }

    #[Test]
    public function missingFieldDefaultsToNull(): void
    {
        $validator = new Validator();
        $validator->addRule('title', new Required());

        $result = $validator->validate([]);

        self::assertTrue($result->failed());
        self::assertSame('required', $result->getViolations()[0]->rule);
    }

    #[Test]
    public function addRulesConvenienceMethod(): void
    {
        $validator = new Validator();
        $validator->addRules('title', [new Required(), new MinLength(3)]);

        $result = $validator->validate(['title' => '']);

        // '' fails Required AND skips MinLength (non-string? no, '' is string but length 0 < 3)
        // Actually '' fails Required (empty string) AND fails MinLength(3) (0 < 3)
        self::assertSame(2, $result->count());
    }

    #[Test]
    public function fluentApiReturnsself(): void
    {
        $validator = new Validator();
        $returned = $validator->addRule('title', new Required());

        self::assertSame($validator, $returned);

        $returned2 = $validator->addRules('email', [new Required()]);

        self::assertSame($validator, $returned2);
    }

    #[Test]
    public function eventBusDispatchesValidationPassedOnSuccess(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);

        $captured = null;
        $provider->addListener(ValidationPassed::class, function (ValidationPassed $e) use (&$captured): void {
            $captured = $e;
        });

        $validator = new Validator($bus);
        $validator->addRule('title', new Required());
        $validator->validate(['title' => 'Hello']);

        self::assertNotNull($captured);
        self::assertSame(['title'], $captured->fields);
    }

    #[Test]
    public function eventBusDispatchesValidationFailedOnFailure(): void
    {
        $provider = new ListenerProvider();
        $bus = new EventBus($provider);

        $captured = null;
        $provider->addListener(ValidationFailed::class, function (ValidationFailed $e) use (&$captured): void {
            $captured = $e;
        });

        $validator = new Validator($bus);
        $validator->addRule('title', new Required());
        $validator->addRule('email', new Required());
        $validator->validate(['title' => '', 'email' => '']);

        self::assertNotNull($captured);
        self::assertSame(['title', 'email'], $captured->fields);
        self::assertSame(2, $captured->violationCount);
        self::assertStringContainsString('title', $captured->firstMessage);
    }

    #[Test]
    public function noEventBusDoesNotThrow(): void
    {
        $validator = new Validator();
        $validator->addRule('title', new Required());
        $result = $validator->validate(['title' => '']);

        self::assertTrue($result->failed());
    }

    #[Test]
    public function validatesMultipleFieldsIndependently(): void
    {
        $validator = new Validator();
        $validator->addRule('title', new Required());
        $validator->addRule('title', new MinLength(3));
        $validator->addRule('status', new Required());

        $result = $validator->validate([
            'title' => 'Hello World',
            'status' => 'published',
        ]);

        self::assertTrue($result->passed());
    }
}
