<?php

declare(strict_types=1);

namespace Xmf\Test\Webhook;

use PHPUnit\Framework\TestCase;
use Xmf\Webhook\WebhookRegistration;

final class WebhookRegistrationTest extends TestCase
{
    private function makeRegistration(array $overrides = []): WebhookRegistration
    {
        $defaults = [
            'id' => 1,
            'eventType' => 'ArticlePublished',
            'url' => 'https://hooks.example.com/xoops',
            'secret' => 'my-secret-key',
            'active' => true,
            'createdAt' => 1700000000,
            'updatedAt' => 1700000000,
        ];

        $data = array_merge($defaults, $overrides);

        return new WebhookRegistration(...$data);
    }

    public function testConstructionAndProperties(): void
    {
        $reg = $this->makeRegistration();

        $this->assertSame(1, $reg->id);
        $this->assertSame('ArticlePublished', $reg->eventType);
        $this->assertSame('https://hooks.example.com/xoops', $reg->url);
        $this->assertSame('my-secret-key', $reg->secret);
        $this->assertTrue($reg->active);
        $this->assertSame(1700000000, $reg->createdAt);
        $this->assertSame(1700000000, $reg->updatedAt);
    }

    public function testJsonSerializeExcludesSecret(): void
    {
        $reg = $this->makeRegistration();
        $json = $reg->jsonSerialize();

        $this->assertArrayHasKey('id', $json);
        $this->assertArrayHasKey('eventType', $json);
        $this->assertArrayHasKey('url', $json);
        $this->assertArrayNotHasKey('secret', $json);
        $this->assertArrayHasKey('active', $json);
        $this->assertArrayHasKey('createdAt', $json);
        $this->assertArrayHasKey('updatedAt', $json);
    }

    public function testJsonSerializeValues(): void
    {
        $reg = $this->makeRegistration();
        $json = $reg->jsonSerialize();

        $this->assertSame(1, $json['id']);
        $this->assertSame('ArticlePublished', $json['eventType']);
        $this->assertSame('https://hooks.example.com/xoops', $json['url']);
        $this->assertTrue($json['active']);
    }

    public function testJsonEncodeProducesValidJson(): void
    {
        $reg = $this->makeRegistration();
        $encoded = json_encode($reg);

        $this->assertIsString($encoded);
        $this->assertStringNotContainsString('my-secret-key', $encoded);

        $decoded = json_decode($encoded, true);
        $this->assertIsArray($decoded);
        $this->assertSame(1, $decoded['id']);
    }

    public function testInactiveRegistration(): void
    {
        $reg = $this->makeRegistration(['active' => false]);
        $this->assertFalse($reg->active);
        $this->assertFalse($reg->jsonSerialize()['active']);
    }
}
