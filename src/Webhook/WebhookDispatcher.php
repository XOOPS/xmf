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

use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Http\Client\SafeClient;
use Xmf\Queue\Queue;
use Xmf\Webhook\Event\WebhookFailed;
use Xmf\Webhook\Event\WebhookSent;

/**
 * Bridges EventBus events to outbound webhook HTTP delivery.
 *
 * On boot(), queries the database for distinct active event types and
 * registers an exact-match listener for each. When an event fires,
 * looks up all active registrations and delivers via Queue (async)
 * or synchronous HTTP POST.
 *
 * Usage:
 *   $dispatcher = new WebhookDispatcher($manager, $provider, $eventBus, $queue);
 *   $dispatcher->boot();  // call once during XOOPS bootstrap
 *
 * Note: handleEvent() guards against recursive dispatch of its own
 * lifecycle events (WebhookSent, WebhookFailed).
 *
 * @tier     infrastructure
 * @requires WebhookManager, ListenerProvider
 */
class WebhookDispatcher
{
    private const TIMEOUT_SECONDS = 5;
    private const USER_AGENT = 'XMF-Webhook/1.0';

    public function __construct(
        private readonly WebhookManager $manager,
        private readonly ListenerProvider $provider,
        private readonly ?EventBus $eventBus = null,
        private readonly ?Queue $queue = null,
        private readonly ?SafeClient $client = null,
    ) {
    }

    /**
     * Register listeners for all active webhook event types.
     *
     * Call once during XOOPS bootstrap. Listener priority is 10 (low)
     * so domain listeners (default 50) fire first.
     */
    public function boot(): void
    {
        $eventTypes = $this->manager->getActiveEventTypes();
        foreach ($eventTypes as $eventType) {
            $this->provider->addListener(
                $eventType,
                function (object $event) use ($eventType): void {
                    $this->handleEvent($event, $eventType);
                },
                priority: 10,
            );
        }
    }

    /**
     * Handle a dispatched event: look up registrations and deliver.
     *
     * Guards against recursive dispatch of WebhookSent/WebhookFailed.
     */
    public function handleEvent(object $event, string $eventType): void
    {
        // Prevent infinite recursion from our own lifecycle events
        if (is_a($eventType, WebhookSent::class, true) || is_a($eventType, WebhookFailed::class, true)) {
            return;
        }

        $registrations = $this->manager->getForEvent($eventType);
        if ($registrations === []) {
            return;
        }

        $payload = $this->eventToPayload($event);

        foreach ($registrations as $registration) {
            if ($this->queue !== null) {
                $this->queue->pushOn('webhooks', new SendWebhookJob(
                    webhookId: $registration->id,
                    url: $registration->url,
                    secret: $registration->secret,
                    eventType: $eventType,
                    payload: json_encode($payload, JSON_THROW_ON_ERROR),
                ));
            } else {
                $result = $this->deliverSync(
                    $registration->url,
                    $registration->secret,
                    $eventType,
                    $payload,
                );

                if ($result->isSuccess()) {
                    $this->eventBus?->dispatch(new WebhookSent(
                        webhookId: $registration->id,
                        url: $registration->url,
                        eventType: $eventType,
                        statusCode: $result->statusCode,
                        duration: $result->duration,
                    ));
                } else {
                    $this->eventBus?->dispatch(new WebhookFailed(
                        webhookId: $registration->id,
                        url: $registration->url,
                        eventType: $eventType,
                        errorMessage: $result->errorMessage,
                        statusCode: $result->statusCode,
                    ));
                }
            }
        }
    }

    /**
     * Manually dispatch a webhook for a given event type with a raw payload.
     *
     * @param string               $eventType The event type string
     * @param array<string, mixed> $payload   The payload data
     */
    public function dispatchManual(string $eventType, array $payload): void
    {
        $registrations = $this->manager->getForEvent($eventType);

        foreach ($registrations as $registration) {
            if ($this->queue !== null) {
                $this->queue->pushOn('webhooks', new SendWebhookJob(
                    webhookId: $registration->id,
                    url: $registration->url,
                    secret: $registration->secret,
                    eventType: $eventType,
                    payload: json_encode($payload, JSON_THROW_ON_ERROR),
                ));
            } else {
                $this->deliverSync(
                    $registration->url,
                    $registration->secret,
                    $eventType,
                    $payload,
                );
            }
        }
    }

    /**
     * Deliver a webhook synchronously via HTTP POST. Only servers of the public internet are
     * called, and redirects are not followed ({@see SafeClient}).
     *
     * @param string               $url       Target URL
     * @param string               $secret    Shared secret (empty = no HMAC)
     * @param string               $eventType Event type for X-Webhook-Event header
     * @param array<string, mixed> $payload   The payload to JSON-encode
     */
    public function deliverSync(
        string $url,
        string $secret,
        string $eventType,
        array $payload,
    ): HttpDeliveryResult {
        $body = json_encode([
            'event' => $eventType,
            'payload' => $payload,
            'timestamp' => time(),
        ], JSON_THROW_ON_ERROR);

        $headers = [
            'Content-Type' => 'application/json',
            'X-Webhook-Event' => $eventType,
        ];
        if ($secret !== '') {
            $headers['X-Webhook-Signature'] = self::computeSignature($body, $secret);
        }

        $client = $this->client ?? new SafeClient(timeout: self::TIMEOUT_SECONDS, userAgent: self::USER_AGENT);
        $startTime = microtime(true);
        $response = $client->post($url, $body, $headers);

        return HttpDeliveryResult::fromResponse($response, microtime(true) - $startTime);
    }

    /**
     * Compute HMAC-SHA256 signature for webhook payload verification.
     */
    public static function computeSignature(string $payload, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $secret);
    }

    /**
     * Convert an event object to a serializable payload array.
     *
     * @return array<string, mixed>
     */
    private function eventToPayload(object $event): array
    {
        if ($event instanceof \JsonSerializable) {
            /** @var mixed $data */
            $data = $event->jsonSerialize();
            if (is_array($data)) {
                /** @var array<string, mixed> $data */
                return $data;
            }
            return ['data' => $data];
        }

        $ref = new \ReflectionObject($event);
        $payload = [];
        foreach ($ref->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            $payload[$prop->getName()] = $prop->getValue($event);
        }
        return $payload;
    }
}
