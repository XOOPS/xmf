<?php

declare(strict_types=1);

namespace Xmf\Test\Webhook;

use PHPUnit\Framework\TestCase;
use Xmf\Webhook\HttpDeliveryResult;

final class HttpDeliveryResultTest extends TestCase
{
    public function testIsSuccessFor2xxStatusCodes(): void
    {
        $result = new HttpDeliveryResult(success: true, statusCode: 200, errorMessage: '', duration: 0.1);
        $this->assertTrue($result->isSuccess());

        $result = new HttpDeliveryResult(success: true, statusCode: 201, errorMessage: '', duration: 0.2);
        $this->assertTrue($result->isSuccess());

        $result = new HttpDeliveryResult(success: true, statusCode: 204, errorMessage: '', duration: 0.05);
        $this->assertTrue($result->isSuccess());
    }

    public function testIsSuccessReturnsFalseForNon2xx(): void
    {
        $result = new HttpDeliveryResult(success: true, statusCode: 404, errorMessage: 'Not Found', duration: 0.3);
        $this->assertFalse($result->isSuccess());

        $result = new HttpDeliveryResult(success: true, statusCode: 500, errorMessage: 'Server Error', duration: 0.4);
        $this->assertFalse($result->isSuccess());

        $result = new HttpDeliveryResult(success: true, statusCode: 301, errorMessage: 'Redirect', duration: 0.1);
        $this->assertFalse($result->isSuccess());
    }

    public function testIsSuccessReturnsFalseForConnectionFailure(): void
    {
        $result = new HttpDeliveryResult(
            success: false,
            statusCode: 0,
            errorMessage: 'Connection timeout',
            duration: 5.0,
        );

        $this->assertFalse($result->isSuccess());
        $this->assertSame(0, $result->statusCode);
        $this->assertSame('Connection timeout', $result->errorMessage);
        $this->assertSame(5.0, $result->duration);
    }
}
