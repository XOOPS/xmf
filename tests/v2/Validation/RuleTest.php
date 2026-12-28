<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Validation\Rule\Callback;
use Xmf\Validation\Rule\InList;
use Xmf\Validation\Rule\MaxLength;
use Xmf\Validation\Rule\MinLength;
use Xmf\Validation\Rule\Regex;
use Xmf\Validation\Rule\Required;

#[CoversClass(Required::class)]
#[CoversClass(MinLength::class)]
#[CoversClass(MaxLength::class)]
#[CoversClass(Regex::class)]
#[CoversClass(Callback::class)]
#[CoversClass(InList::class)]
final class RuleTest extends TestCase
{
    // --- Required ---

    #[Test]
    public function requiredRejectsNull(): void
    {
        $rule = new Required();
        $v = $rule->validate(null, 'name');

        self::assertNotNull($v);
        self::assertSame('required', $v->rule);
    }

    #[Test]
    public function requiredRejectsEmptyString(): void
    {
        $rule = new Required();
        self::assertNotNull($rule->validate('', 'name'));
    }

    #[Test]
    public function requiredRejectsEmptyArray(): void
    {
        $rule = new Required();
        self::assertNotNull($rule->validate([], 'tags'));
    }

    #[Test]
    public function requiredAcceptsNonEmptyValues(): void
    {
        $rule = new Required();
        self::assertNull($rule->validate('hello', 'name'));
        self::assertNull($rule->validate(0, 'count'));
        self::assertNull($rule->validate(false, 'flag'));
        self::assertNull($rule->validate([1], 'items'));
    }

    // --- MinLength ---

    #[Test]
    public function minLengthRejectsTooShort(): void
    {
        $rule = new MinLength(5);
        $v = $rule->validate('abc', 'title');

        self::assertNotNull($v);
        self::assertSame('min_length', $v->rule);
    }

    #[Test]
    public function minLengthAcceptsAtBoundary(): void
    {
        $rule = new MinLength(3);
        self::assertNull($rule->validate('abc', 'title'));
    }

    #[Test]
    public function minLengthSkipsNonString(): void
    {
        $rule = new MinLength(5);
        self::assertNull($rule->validate(null, 'title'));
        self::assertNull($rule->validate(42, 'title'));
    }

    #[Test]
    public function minLengthHandlesMultibyte(): void
    {
        $rule = new MinLength(3);
        // 3 multibyte characters
        self::assertNull($rule->validate('日本語', 'text'));
        // 2 multibyte characters — too short
        self::assertNotNull($rule->validate('日本', 'text'));
    }

    // --- MaxLength ---

    #[Test]
    public function maxLengthRejectsTooLong(): void
    {
        $rule = new MaxLength(5);
        $v = $rule->validate('toolong', 'title');

        self::assertNotNull($v);
        self::assertSame('max_length', $v->rule);
    }

    #[Test]
    public function maxLengthAcceptsAtBoundary(): void
    {
        $rule = new MaxLength(5);
        self::assertNull($rule->validate('exact', 'title'));
    }

    #[Test]
    public function maxLengthSkipsNonString(): void
    {
        $rule = new MaxLength(5);
        self::assertNull($rule->validate(null, 'title'));
    }

    // --- Regex ---

    #[Test]
    public function regexRejectsNonMatching(): void
    {
        $rule = new Regex('/^[a-z]+$/');
        $v = $rule->validate('ABC123', 'slug');

        self::assertNotNull($v);
        self::assertSame('regex', $v->rule);
    }

    #[Test]
    public function regexAcceptsMatching(): void
    {
        $rule = new Regex('/^[a-z]+$/');
        self::assertNull($rule->validate('hello', 'slug'));
    }

    #[Test]
    public function regexSkipsNonString(): void
    {
        $rule = new Regex('/^[a-z]+$/');
        self::assertNull($rule->validate(null, 'slug'));
    }

    // --- Callback ---

    #[Test]
    public function callbackUsesCallableResult(): void
    {
        $rule = new Callback(fn(mixed $v): bool => $v > 0);

        self::assertNull($rule->validate(5, 'amount'));
        self::assertNotNull($rule->validate(-1, 'amount'));
    }

    #[Test]
    public function callbackUsesCustomMessage(): void
    {
        $rule = new Callback(
            fn(mixed $v): bool => false,
            message: 'Custom: %s bad',
        );

        $v = $rule->validate('x', 'field');
        self::assertNotNull($v);
        self::assertSame('Custom: field bad', $v->message);
    }

    #[Test]
    public function callbackUsesCustomRuleName(): void
    {
        $rule = new Callback(
            fn(mixed $v): bool => false,
            ruleName: 'positive_number',
        );

        $v = $rule->validate(-1, 'amount');
        self::assertNotNull($v);
        self::assertSame('positive_number', $v->rule);
    }

    // --- InList ---

    #[Test]
    public function inListRejectsValueNotInList(): void
    {
        $rule = new InList(['draft', 'published', 'archived']);
        $v = $rule->validate('deleted', 'status');

        self::assertNotNull($v);
        self::assertSame('in_list', $v->rule);
        self::assertStringContainsString('draft, published, archived', $v->message);
    }

    #[Test]
    public function inListAcceptsValueInList(): void
    {
        $rule = new InList(['draft', 'published', 'archived']);
        self::assertNull($rule->validate('published', 'status'));
    }

    #[Test]
    public function inListUsesStrictComparisonByDefault(): void
    {
        $rule = new InList([1, 2, 3]);
        // '1' (string) is not strictly equal to 1 (int)
        self::assertNotNull($rule->validate('1', 'id'));
    }

    #[Test]
    public function inListLooseComparisonWhenDisabled(): void
    {
        $rule = new InList([1, 2, 3], strict: false);
        // '1' loosely equals 1
        self::assertNull($rule->validate('1', 'id'));
    }
}
