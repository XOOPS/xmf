<?php

declare(strict_types=1);

namespace Xmf\Test\Config;

use PHPUnit\Framework\TestCase;
use Xmf\Config\ConfigManager;
use Xmf\Config\ConfigSchema;

final class ConfigManagerTest extends TestCase
{
    private ConfigManager $config;

    protected function setUp(): void
    {
        $this->config = new ConfigManager();
    }

    public function testDefineAndLoad(): void
    {
        $this->config->defineSchema(
            new ConfigSchema('app.name', 'string', 'Default App'),
        );
        $this->config->load(['app.name' => 'My App']);
        $this->assertSame('My App', $this->config->get('app.name'));
    }

    public function testDefaultValue(): void
    {
        $this->config->defineSchema(
            new ConfigSchema('debug', 'bool', false),
        );
        $this->config->load([]);
        $this->assertFalse($this->config->get('debug'));
    }

    public function testEnvOverrides(): void
    {
        $this->config->defineSchema(
            new ConfigSchema('db.host', 'string', 'localhost'),
        );
        $this->config->load(
            ['db.host' => 'prod.db'],
            ['db.host' => 'test.db'],
        );
        $this->assertSame('test.db', $this->config->get('db.host'));
    }

    public function testRequiredMissingThrows(): void
    {
        $this->config->defineSchema(
            new ConfigSchema('secret', 'string', null, true),
        );
        $this->expectException(\RuntimeException::class);
        $this->config->load([]);
    }

    public function testAllowedValuesViolation(): void
    {
        $this->config->defineSchema(
            new ConfigSchema('env', 'string', 'dev', false, ['dev', 'staging', 'prod']),
        );
        $this->expectException(\InvalidArgumentException::class);
        $this->config->load(['env' => 'testing']);
    }

    public function testDotNotationAccess(): void
    {
        $this->config->load(['db' => ['host' => 'localhost', 'port' => 3306]]);
        $this->assertSame('localhost', $this->config->get('db.host'));
        $this->assertSame(3306, $this->config->get('db.port'));
    }

    public function testGetReturnsNullForMissing(): void
    {
        $this->assertNull($this->config->get('nonexistent'));
        $this->assertNull($this->config->get('a.b.c'));
    }
}
