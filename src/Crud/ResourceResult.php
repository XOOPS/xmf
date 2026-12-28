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

namespace Xmf\Crud;

/**
 * Result of a CRUD operation with status code and metadata.
 *
 * Carries the operation outcome including HTTP-style status codes,
 * data payload, and pagination metadata for list operations.
 *
 * Usage:
 *   $result = ResourceResult::ok($entity);
 *   $result = ResourceResult::ok($items, 200, ['total' => 42, 'page' => 1]);
 *   $result = ResourceResult::fail('Not found', 404);
 *   $result = ResourceResult::forbidden();
 */
final readonly class ResourceResult implements \JsonSerializable
{
    /**
     * @param array<string, mixed>|null $meta
     */
    private function __construct(
        public bool $success,
        public mixed $data,
        public ?string $message,
        public int $statusCode,
        public ?array $meta = null,
    ) {
    }

    /**
     * Success result.
     *
     * @param array<string, mixed>|null $meta
     */
    public static function ok(mixed $data = null, int $statusCode = 200, ?array $meta = null): self
    {
        return new self(true, $data, null, $statusCode, $meta);
    }

    /**
     * Failure result.
     */
    public static function fail(string $message, int $statusCode = 400): self
    {
        return new self(false, null, $message, $statusCode);
    }

    /**
     * 403 Forbidden shortcut.
     */
    public static function forbidden(string $message = 'Forbidden'): self
    {
        return new self(false, null, $message, 403);
    }

    /**
     * 404 Not Found shortcut.
     */
    public static function notFound(string $message = 'Not found'): self
    {
        return new self(false, null, $message, 404);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $result = ['success' => $this->success];

        if ($this->data !== null) {
            $result['data'] = $this->data;
        }

        if ($this->message !== null) {
            $result['message'] = $this->message;
        }

        if ($this->meta !== null) {
            $result['meta'] = $this->meta;
        }

        return $result;
    }
}
