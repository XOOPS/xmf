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

namespace Xmf\Notification;

/**
 * Immutable value object representing a stored in-app notification.
 *
 * Corresponds to a row in the xmf_notifications table.
 *
 * @tier     infrastructure
 */
final readonly class InAppNotification implements \JsonSerializable
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $type,
        public string $subject,
        public string $body,
        public bool $read,
        public int $createdAt,
        public ?int $readAt,
    ) {
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->userId,
            'type' => $this->type,
            'subject' => $this->subject,
            'body' => $this->body,
            'read' => $this->read,
            'createdAt' => $this->createdAt,
            'readAt' => $this->readAt,
        ];
    }
}
