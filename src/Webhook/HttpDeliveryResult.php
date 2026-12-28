<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Webhook;

use Xmf\Http\Client\SafeResponse;

/**
 * Immutable result of an HTTP webhook delivery attempt.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class HttpDeliveryResult
{
    public function __construct(
        public bool $success,
        public int $statusCode,
        public string $errorMessage,
        public float $duration,
    ) {
    }

    public static function fromResponse(SafeResponse $response, float $duration): self
    {
        $success = $response->isSuccess();

        return new self(
            success: $success,
            statusCode: $response->status,
            errorMessage: $success ? '' : ($response->error !== '' ? 'HTTP request failed: ' . $response->error : "HTTP {$response->status}"),
            duration: $duration,
        );
    }

    public function isSuccess(): bool
    {
        return $this->success && $this->statusCode >= 200 && $this->statusCode < 300;
    }
}
