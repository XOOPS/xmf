<?php

declare(strict_types=1);

namespace Xmf\Test\Api;

use PHPUnit\Framework\TestCase;
use Xmf\Api\ApiResponse;

final class ApiResponseTest extends TestCase
{
    public function testJsonSerializeSuccess(): void
    {
        $response = new ApiResponse(true, ['id' => 1], 'OK');
        $json = $response->jsonSerialize();
        $this->assertTrue($json['success']);
        $this->assertSame(['id' => 1], $json['data']);
        $this->assertSame('OK', $json['message']);
    }

    public function testJsonSerializeOmitsNulls(): void
    {
        $response = new ApiResponse(true, 'data');
        $json = $response->jsonSerialize();
        $this->assertArrayNotHasKey('message', $json);
        $this->assertArrayNotHasKey('meta', $json);
    }

    public function testJsonSerializeWithMeta(): void
    {
        $response = new ApiResponse(true, null, null, 200, ['page' => 1]);
        $json = $response->jsonSerialize();
        $this->assertSame(['page' => 1], $json['meta']);
    }

    public function testJsonEncode(): void
    {
        $response = new ApiResponse(false, null, 'Error', 500);
        $encoded = json_encode($response);
        $this->assertIsString($encoded);
        $decoded = json_decode($encoded, true);
        $this->assertFalse($decoded['success']);
        $this->assertSame('Error', $decoded['message']);
    }
}
