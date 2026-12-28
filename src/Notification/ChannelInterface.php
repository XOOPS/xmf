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
 * Contract for notification delivery channels.
 *
 * Each channel handles delivery to a specific medium (email, in-app, SMS, etc.).
 * Channels are registered with NotificationManager and resolved by name.
 *
 * @tier     infrastructure
 */
interface ChannelInterface
{
    /**
     * Unique channel name (e.g., 'email', 'inapp').
     */
    public function name(): string;

    /**
     * Deliver a notification to a specific user via this channel.
     *
     * @param int                 $userId  Target user ID
     * @param NotificationPayload $payload The notification content
     *
     * @throws \RuntimeException on delivery failure
     */
    public function send(int $userId, NotificationPayload $payload): void;
}
