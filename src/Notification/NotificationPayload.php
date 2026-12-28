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
 * Immutable value object carrying notification content.
 *
 * Channel-agnostic: carries subject, body (plain text), HTML body (optional),
 * and an extensible data bag for channel-specific rendering.
 *
 * @tier     infrastructure
 */
final readonly class NotificationPayload implements \JsonSerializable
{
    /**
     * @param string               $subject   Short subject/title
     * @param string               $body      Plain-text body
     * @param string               $htmlBody  HTML body (optional, '' = use plain)
     * @param string               $type      Notification type/category
     * @param array<string, mixed> $data      Extra data for channel-specific rendering
     */
    public function __construct(
        public string $subject,
        public string $body,
        public string $htmlBody = '',
        public string $type = 'general',
        public array $data = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'subject' => $this->subject,
            'body' => $this->body,
            'htmlBody' => $this->htmlBody,
            'type' => $this->type,
            'data' => $this->data,
        ];
    }
}
