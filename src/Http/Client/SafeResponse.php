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

namespace Xmf\Http\Client;

/**
 * Answer to a request of {@see SafeClient}.
 *
 * Either the other server answered (status above 0, whatever the status is), or `error`
 * holds one of the ERROR_* texts of SafeClient or the message of curl.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class SafeResponse
{
    public function __construct(
        public int $status = 0,
        public string $body = '',
        public string $error = '',
    ) {
    }

    public static function failed(string $error): self
    {
        return new self(error: $error);
    }

    /** The server answered with a status from 200 to 299. */
    public function isSuccess(): bool
    {
        return $this->error === '' && $this->status >= 200 && $this->status < 300;
    }

    /**
     * The body as an array, or null when it is not a JSON object or list.
     *
     * @return array<array-key, mixed>|null
     */
    public function json(): ?array
    {
        $data = json_decode($this->body, true);

        return is_array($data) ? $data : null;
    }
}
