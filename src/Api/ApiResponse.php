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

namespace Xmf\Api;

use Xmf\Http\Message\HttpResponse;

/** @tier api  @source Pi Engine  @requires PHP 8.4+ */
readonly class ApiResponse implements \JsonSerializable
{
    public function __construct(
        public bool $success,
        public mixed $data = null,
        public ?string $message = null,
        public int $statusCode = 200,
        public ?array $meta = null,
    ) {
    }

    /**
     * The answer for the visitor, also for middleware that stops a request.
     *
     * @return HttpResponse with the status code of this answer
     */
    public function toHttpResponse(): HttpResponse
    {
        return HttpResponse::json($this->jsonSerialize(), $this->statusCode);
    }

    public function jsonSerialize(): array
    {
        $result = [
            'success' => $this->success,
            'data' => $this->data,
        ];

        if ($this->message !== null) {
            $result['message'] = $this->message;
        }

        if ($this->meta !== null) {
            $result['meta'] = $this->meta;
        }

        return $result;
    }
}
