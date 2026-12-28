<?php

declare(strict_types=1);

namespace Xmf\Api;

final readonly class PaginationRequest
{
    public function __construct(
        public int $limit = 20,
        public int $offset = 0,
        public ?string $cursor = null,
    ) {
        if ($limit < 1 || $limit > 100) {
            throw new \InvalidArgumentException('Pagination limit must be between 1 and 100.');
        }
        if ($offset < 0) {
            throw new \InvalidArgumentException('Pagination offset cannot be negative.');
        }
        if ($cursor !== null && $offset !== 0) {
            throw new \InvalidArgumentException('Cursor and offset pagination cannot be combined.');
        }
    }
}
