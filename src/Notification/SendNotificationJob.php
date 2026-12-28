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

use Xmf\Container\Container;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;

/**
 * Queue job for asynchronous notification delivery.
 *
 * Pushed by NotificationManager when Queue is available. QueueRunner
 * processes these with retry/backoff support.
 *
 * At execution time, resolves NotificationManager from Container
 * and calls deliverSync() with the reconstructed payload.
 *
 * @tier     infrastructure
 * @requires Container (for resolving NotificationManager at execution time)
 */
#[QueuedJob(queue: 'notifications', retries: 3, backoff: 30, timeout: 30)]
final class SendNotificationJob implements JobInterface
{
    private readonly string $id;

    /**
     * @param int      $userId
     * @param string[] $channelNames
     * @param string   $subject
     * @param string   $body
     * @param string   $htmlBody
     * @param string   $type
     * @param string   $data JSON-encoded data array
     */
    public function __construct(
        public readonly int $userId,
        public readonly array $channelNames,
        public readonly string $subject,
        public readonly string $body,
        public readonly string $htmlBody,
        public readonly string $type,
        public readonly string $data,
    ) {
        $this->id = bin2hex(random_bytes(16));
    }

    public function handle(Container $c): void
    {
        if (!$c->has(NotificationManager::class)) {
            throw new \RuntimeException('NotificationManager not registered in container');
        }

        /** @var NotificationManager $manager */
        $manager = $c->get(NotificationManager::class);

        /** @var array<string, mixed> $dataArray */
        $dataArray = json_decode($this->data, true, 512, JSON_THROW_ON_ERROR);

        $payload = new NotificationPayload(
            subject: $this->subject,
            body: $this->body,
            htmlBody: $this->htmlBody,
            type: $this->type,
            data: $dataArray,
        );

        $manager->deliverSync($this->channelNames, $this->userId, $payload);
    }

    public function getId(): string
    {
        return $this->id;
    }
}
