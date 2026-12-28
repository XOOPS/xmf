<?php

declare(strict_types=1);

namespace Xmf\Test\Notification;

use PHPUnit\Framework\TestCase;
use Xmf\Notification\NotificationPayload;

final class NotificationPayloadTest extends TestCase
{
    public function testConstructionWithAllParams(): void
    {
        $payload = new NotificationPayload(
            subject: 'Test Subject',
            body: 'Test body text',
            htmlBody: '<p>Test body</p>',
            type: 'article.published',
            data: ['articleId' => 42],
        );

        $this->assertSame('Test Subject', $payload->subject);
        $this->assertSame('Test body text', $payload->body);
        $this->assertSame('<p>Test body</p>', $payload->htmlBody);
        $this->assertSame('article.published', $payload->type);
        $this->assertSame(['articleId' => 42], $payload->data);
    }

    public function testConstructionWithDefaults(): void
    {
        $payload = new NotificationPayload(
            subject: 'Hello',
            body: 'World',
        );

        $this->assertSame('', $payload->htmlBody);
        $this->assertSame('general', $payload->type);
        $this->assertSame([], $payload->data);
    }

    public function testJsonSerializeReturnsAllFields(): void
    {
        $payload = new NotificationPayload(
            subject: 'Sub',
            body: 'Body',
            htmlBody: '<b>Body</b>',
            type: 'test',
            data: ['key' => 'value'],
        );

        $json = $payload->jsonSerialize();

        $this->assertSame('Sub', $json['subject']);
        $this->assertSame('Body', $json['body']);
        $this->assertSame('<b>Body</b>', $json['htmlBody']);
        $this->assertSame('test', $json['type']);
        $this->assertSame(['key' => 'value'], $json['data']);
    }

    public function testJsonEncodeProducesValidJson(): void
    {
        $payload = new NotificationPayload(subject: 'Test', body: 'Body');

        $encoded = json_encode($payload);
        $this->assertIsString($encoded);

        $decoded = json_decode($encoded, true);
        $this->assertIsArray($decoded);
        $this->assertSame('Test', $decoded['subject']);
    }

    public function testDataBagPreserved(): void
    {
        $data = ['userId' => 1, 'nested' => ['a' => 'b']];
        $payload = new NotificationPayload(subject: 'X', body: 'Y', data: $data);

        $this->assertSame($data, $payload->data);
        $this->assertSame($data, $payload->jsonSerialize()['data']);
    }
}
