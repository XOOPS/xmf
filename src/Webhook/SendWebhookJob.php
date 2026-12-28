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

use Xmf\Container\Container;
use Xmf\Event\EventBus;
use Xmf\Http\Client\SafeClient;
use Xmf\Queue\JobInterface;
use Xmf\Queue\QueuedJob;
use Xmf\Webhook\Event\WebhookFailed;
use Xmf\Webhook\Event\WebhookSent;

/**
 * Queue job for asynchronous webhook delivery.
 *
 * Pushed by WebhookDispatcher when Queue is available. QueueRunner
 * processes these with retry/backoff support.
 *
 * Jobs must be serializable, so the client is made (or taken from the container) when the
 * job runs.
 *
 * @tier     infrastructure
 * @requires Container (for resolving EventBus at execution time)
 */
#[QueuedJob(queue: 'webhooks', retries: 3, backoff: 30, timeout: 15)]
final class SendWebhookJob implements JobInterface
{
    private readonly string $id;

    public function __construct(
        public readonly int $webhookId,
        public readonly string $url,
        public readonly string $secret,
        public readonly string $eventType,
        public readonly string $payload,
    ) {
        $this->id = bin2hex(random_bytes(16));
    }

    public function handle(Container $c): void
    {
        /** @var SafeClient $client */
        $client = $c->has(SafeClient::class) ? $c->get(SafeClient::class) : new SafeClient(userAgent: 'XMF-Webhook/1.0');
        $result = $this->deliver($client);

        if ($c->has(EventBus::class)) {
            /** @var EventBus $eventBus */
            $eventBus = $c->get(EventBus::class);

            if ($result->isSuccess()) {
                $eventBus->dispatch(new WebhookSent(
                    webhookId: $this->webhookId,
                    url: $this->url,
                    eventType: $this->eventType,
                    statusCode: $result->statusCode,
                    duration: $result->duration,
                ));
            } else {
                $eventBus->dispatch(new WebhookFailed(
                    webhookId: $this->webhookId,
                    url: $this->url,
                    eventType: $this->eventType,
                    errorMessage: $result->errorMessage,
                    statusCode: $result->statusCode,
                ));
            }
        }

        if (!$result->isSuccess()) {
            throw new \RuntimeException("Webhook delivery failed: {$result->errorMessage}");
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    private function deliver(SafeClient $client): HttpDeliveryResult
    {
        $body = json_encode([
            'event' => $this->eventType,
            'payload' => json_decode($this->payload, true, 512, JSON_THROW_ON_ERROR),
            'timestamp' => time(),
        ], JSON_THROW_ON_ERROR);

        $headers = [
            'Content-Type' => 'application/json',
            'X-Webhook-Event' => $this->eventType,
        ];
        if ($this->secret !== '') {
            $headers['X-Webhook-Signature'] = WebhookDispatcher::computeSignature($body, $this->secret);
        }

        $startTime = microtime(true);
        $response = $client->post($this->url, $body, $headers);

        return HttpDeliveryResult::fromResponse($response, microtime(true) - $startTime);
    }
}
