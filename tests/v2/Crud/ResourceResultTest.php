<?php

declare(strict_types=1);

namespace Xmf\Test\Crud;

use PHPUnit\Framework\TestCase;
use Xmf\Crud\ResourceResult;

/**
 * @covers \Xmf\Crud\ResourceResult
 */
final class ResourceResultTest extends TestCase
{
    public function testOkWithData(): void
    {
        $result = ResourceResult::ok(['id' => 1, 'title' => 'Hello']);

        self::assertTrue($result->success);
        self::assertSame(['id' => 1, 'title' => 'Hello'], $result->data);
        self::assertNull($result->message);
        self::assertSame(200, $result->statusCode);
        self::assertNull($result->meta);
    }

    public function testOkWithStatusCodeAndMeta(): void
    {
        $result = ResourceResult::ok(null, 201, ['total' => 42]);

        self::assertTrue($result->success);
        self::assertNull($result->data);
        self::assertSame(201, $result->statusCode);
        self::assertSame(['total' => 42], $result->meta);
    }

    public function testFail(): void
    {
        $result = ResourceResult::fail('Validation error', 422);

        self::assertFalse($result->success);
        self::assertNull($result->data);
        self::assertSame('Validation error', $result->message);
        self::assertSame(422, $result->statusCode);
    }

    public function testFailDefaultStatusCode(): void
    {
        $result = ResourceResult::fail('Bad request');

        self::assertSame(400, $result->statusCode);
    }

    public function testForbidden(): void
    {
        $result = ResourceResult::forbidden();

        self::assertFalse($result->success);
        self::assertSame('Forbidden', $result->message);
        self::assertSame(403, $result->statusCode);
    }

    public function testForbiddenWithCustomMessage(): void
    {
        $result = ResourceResult::forbidden('Insufficient permissions');

        self::assertSame('Insufficient permissions', $result->message);
        self::assertSame(403, $result->statusCode);
    }

    public function testNotFound(): void
    {
        $result = ResourceResult::notFound();

        self::assertFalse($result->success);
        self::assertSame('Not found', $result->message);
        self::assertSame(404, $result->statusCode);
    }

    public function testNotFoundWithCustomMessage(): void
    {
        $result = ResourceResult::notFound('Post not found');

        self::assertSame('Post not found', $result->message);
    }

    // ---------------------------------------------------------------
    // JSON serialization
    // ---------------------------------------------------------------

    public function testJsonSerializeSuccess(): void
    {
        $result = ResourceResult::ok(['id' => 1], 200, ['page' => 1]);
        $json = $result->jsonSerialize();

        self::assertTrue($json['success']);
        self::assertSame(['id' => 1], $json['data']);
        self::assertSame(['page' => 1], $json['meta']);
        self::assertArrayNotHasKey('message', $json);
    }

    public function testJsonSerializeFailure(): void
    {
        $result = ResourceResult::fail('Error', 500);
        $json = $result->jsonSerialize();

        self::assertFalse($json['success']);
        self::assertSame('Error', $json['message']);
        self::assertArrayNotHasKey('data', $json);
        self::assertArrayNotHasKey('meta', $json);
    }

    public function testJsonSerializeMinimal(): void
    {
        $result = ResourceResult::ok();
        $json = $result->jsonSerialize();

        self::assertTrue($json['success']);
        self::assertArrayNotHasKey('data', $json);
        self::assertArrayNotHasKey('message', $json);
        self::assertArrayNotHasKey('meta', $json);
    }
}
