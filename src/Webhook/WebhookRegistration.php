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

/**
 * Immutable value object representing a webhook registration.
 *
 * Corresponds to a row in the xmf_webhooks table.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class WebhookRegistration implements \JsonSerializable
{
    public function __construct(
        public int $id,
        public string $eventType,
        public string $url,
        public string $secret,
        public bool $active,
        public int $createdAt,
        public int $updatedAt,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'eventType' => $this->eventType,
            'url' => $this->url,
            // secret intentionally excluded to prevent accidental exposure
            'active' => $this->active,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
