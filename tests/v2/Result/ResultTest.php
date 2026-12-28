<?php

declare(strict_types=1);

namespace Xmf\Test\Result;

use PHPUnit\Framework\TestCase;
use Xmf\Result\Result;

/**
 * @covers \Xmf\Result\Result
 */
final class ResultTest extends TestCase
{
    // ---------------------------------------------------------------
    // Construction
    // ---------------------------------------------------------------

    public function testOkCreatesSuccessResult(): void
    {
        $result = Result::ok('payload');
        self::assertTrue($result->isOk());
        self::assertFalse($result->isFail());
    }

    public function testOkWithNullPayload(): void
    {
        $result = Result::ok(null);
        self::assertTrue($result->isOk());
        self::assertNull($result->value());
    }

    public function testOkWithoutArgument(): void
    {
        $result = Result::ok();
        self::assertTrue($result->isOk());
        self::assertNull($result->value());
    }

    public function testFailCreatesFailureResult(): void
    {
        $result = Result::fail('Something went wrong');
        self::assertFalse($result->isOk());
        self::assertTrue($result->isFail());
    }

    public function testFailWithErrors(): void
    {
        $errors = ['title' => 'Required', 'email' => 'Invalid format'];
        $result = Result::fail('Validation failed', $errors);
        self::assertTrue($result->isFail());
        self::assertSame('Validation failed', $result->errorMessage());
        self::assertSame($errors, $result->errors());
    }

    // ---------------------------------------------------------------
    // Value access
    // ---------------------------------------------------------------

    public function testValueReturnsPayloadOnSuccess(): void
    {
        $data = ['id' => 1, 'title' => 'Test'];
        $result = Result::ok($data);
        self::assertSame($data, $result->value());
    }

    public function testValueThrowsOnFailure(): void
    {
        $result = Result::fail('Not found');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot access value of a failed Result: Not found');
        $result->value();
    }

    public function testValueOrReturnsPayloadOnSuccess(): void
    {
        $result = Result::ok(42);
        self::assertSame(42, $result->valueOr(0));
    }

    public function testValueOrReturnsDefaultOnFailure(): void
    {
        $result = Result::fail('Error');
        self::assertSame(0, $result->valueOr(0));
    }

    public function testValueOrReturnsNullDefaultOnFailure(): void
    {
        $result = Result::fail('Error');
        self::assertNull($result->valueOr(null));
    }

    // ---------------------------------------------------------------
    // Error access
    // ---------------------------------------------------------------

    public function testErrorMessageEmptyOnSuccess(): void
    {
        $result = Result::ok('data');
        self::assertSame('', $result->errorMessage());
    }

    public function testErrorsEmptyOnSuccess(): void
    {
        $result = Result::ok('data');
        self::assertSame([], $result->errors());
    }

    public function testErrorMessageOnFailure(): void
    {
        $result = Result::fail('Database error');
        self::assertSame('Database error', $result->errorMessage());
    }

    public function testErrorsEmptyWhenNotProvided(): void
    {
        $result = Result::fail('Error');
        self::assertSame([], $result->errors());
    }

    public function testErrorsWithListValues(): void
    {
        $errors = ['name' => ['Too short', 'Contains invalid chars']];
        $result = Result::fail('Validation', $errors);
        self::assertSame($errors, $result->errors());
    }

    // ---------------------------------------------------------------
    // Monadic operations
    // ---------------------------------------------------------------

    public function testAndThenChainsOnSuccess(): void
    {
        $result = Result::ok(5)
            ->andThen(fn(int $v) => Result::ok($v * 2));

        self::assertTrue($result->isOk());
        self::assertSame(10, $result->value());
    }

    public function testAndThenSkipsOnFailure(): void
    {
        $called = false;
        $result = Result::fail('Error')
            ->andThen(function ($v) use (&$called) {
                $called = true;
                return Result::ok($v);
            });

        self::assertFalse($called);
        self::assertTrue($result->isFail());
        self::assertSame('Error', $result->errorMessage());
    }

    public function testAndThenPropagatesFailureFromCallback(): void
    {
        $result = Result::ok(5)
            ->andThen(fn(int $v) => Result::fail('Transform failed'));

        self::assertTrue($result->isFail());
        self::assertSame('Transform failed', $result->errorMessage());
    }

    public function testAndThenChainMultiple(): void
    {
        $result = Result::ok(2)
            ->andThen(fn(int $v) => Result::ok($v + 3))
            ->andThen(fn(int $v) => Result::ok($v * 10));

        self::assertTrue($result->isOk());
        self::assertSame(50, $result->value());
    }

    public function testAndThenChainStopsAtFirstFailure(): void
    {
        $result = Result::ok(2)
            ->andThen(fn(int $v) => Result::fail('Step 2 failed'))
            ->andThen(fn(int $v) => Result::ok($v * 10));

        self::assertTrue($result->isFail());
        self::assertSame('Step 2 failed', $result->errorMessage());
    }

    public function testMapTransformsOnSuccess(): void
    {
        $result = Result::ok(5)->map(fn(int $v) => $v * 3);

        self::assertTrue($result->isOk());
        self::assertSame(15, $result->value());
    }

    public function testMapSkipsOnFailure(): void
    {
        $called = false;
        $result = Result::fail('Error')->map(function ($v) use (&$called) {
            $called = true;
            return $v;
        });

        self::assertFalse($called);
        self::assertTrue($result->isFail());
    }

    public function testMapChainMultiple(): void
    {
        $result = Result::ok('hello')
            ->map(fn(string $v) => strtoupper($v))
            ->map(fn(string $v) => $v . '!');

        self::assertTrue($result->isOk());
        self::assertSame('HELLO!', $result->value());
    }

    public function testMixedAndThenAndMap(): void
    {
        $result = Result::ok(10)
            ->map(fn(int $v) => $v + 5)
            ->andThen(fn(int $v) => $v > 10 ? Result::ok($v) : Result::fail('Too small'))
            ->map(fn(int $v) => "Value: {$v}");

        self::assertTrue($result->isOk());
        self::assertSame('Value: 15', $result->value());
    }

    // ---------------------------------------------------------------
    // Backward-compatible aliases
    // ---------------------------------------------------------------

    public function testIsSuccessAlias(): void
    {
        self::assertTrue(Result::ok('x')->isSuccess());
        self::assertFalse(Result::fail('x')->isSuccess());
    }

    public function testGetDataAlias(): void
    {
        $result = Result::ok(['key' => 'val']);
        self::assertSame(['key' => 'val'], $result->getData());
    }

    public function testGetDataThrowsOnFailure(): void
    {
        $this->expectException(\RuntimeException::class);
        Result::fail('error')->getData();
    }

    public function testGetMessageAlias(): void
    {
        self::assertSame('', Result::ok('x')->getMessage());
        self::assertSame('err', Result::fail('err')->getMessage());
    }

    // ---------------------------------------------------------------
    // Type variety
    // ---------------------------------------------------------------

    public function testOkWithObject(): void
    {
        $obj = new \stdClass();
        $obj->name = 'test';
        $result = Result::ok($obj);
        self::assertSame($obj, $result->value());
    }

    public function testOkWithArray(): void
    {
        $result = Result::ok([1, 2, 3]);
        self::assertSame([1, 2, 3], $result->value());
    }

    public function testOkWithBool(): void
    {
        $result = Result::ok(false);
        self::assertTrue($result->isOk());
        self::assertFalse($result->value());
    }

    public function testOkWithZero(): void
    {
        $result = Result::ok(0);
        self::assertTrue($result->isOk());
        self::assertSame(0, $result->value());
    }

    public function testOkWithEmptyString(): void
    {
        $result = Result::ok('');
        self::assertTrue($result->isOk());
        self::assertSame('', $result->value());
    }
}
