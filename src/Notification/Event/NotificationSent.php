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

namespace Xmf\Notification\Event;

/**
 * Dispatched after a notification is successfully delivered via a channel.
 *
 * @tier     infrastructure
 */
final readonly class NotificationSent
{
    public function __construct(
        public int $userId,
        public string $channel,
        public string $type,
        public string $subject,
    ) {
    }
}
